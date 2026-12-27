<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Кеш вмісту сайту (меню, контакти, інфосторінки, галереї, новини). Будь-яка зміна в адмінці скидає його весь: сторінка
 * складається з кількох записів (пункт меню, блоки, фото), і вибіркове скидання легко щось пропустило б.
 *
 * Скидання — це нова версія: запис зі старою вважається відсутнім. Версія читається до запиту в базу, тож дані, прочитані
 * до зміни, а записані в кеш після неї, лягають зі старою версією й нікому не потрапляють. Версія лежить у значенні, а не в
 * ключі: новий запис замінює старий, і таблиця cache не росте з кожною зміною в адмінці.
 */
class PublicContentCache
{
    private const VERSION_KEY = 'public_content_version';

    /**
     * Скільки секунд живе запис: обмежує наслідки змін у базі повз адмінку.
     */
    private const TTL_SECONDS = 3600;

    /**
     * Дані з кешу або з $load. Лише масиви: об'єкти з кешу не відновлюються (cache.serializable_classes). null не
     * кешується.
     *
     * @param  Closure(): ?array<mixed>  $load
     * @return array<mixed>|null
     */
    public function remember(string $key, Closure $load): ?array
    {
        $version = $this->version();
        // Хеш — бо слаг буває до 255 символів, а це вже межа всього ключа в таблиці cache
        $key = 'public_content:'.hash('xxh128', $key);
        $cached = Cache::get($key);

        if (($cached['version'] ?? null) === $version) {
            return $cached['data'];
        }

        $data = $load();

        if ($data !== null) {
            Cache::put($key, ['version' => $version, 'data' => $data], self::TTL_SECONDS);
        }

        return $data;
    }

    /**
     * Запис, знайдений за слагом з адреси. MySQL порівнює slug без урахування регістру й кінцевих пробілів, тож
     * кешується лише точна адреса: інших варіантів необмежено багато, і їх може вигадати будь-хто.
     *
     * @param  Closure(): array<string, mixed>  $load  дані запису разом з полем slug
     * @return array<string, mixed>
     */
    public function rememberBySlug(string $prefix, string $slug, Closure $load): array
    {
        $record = null;

        $cached = $this->remember("{$prefix}:{$slug}", function () use ($load, $slug, &$record): ?array {
            $record = $load();

            return $record['slug'] === $slug ? $record : null;
        });

        return $cached ?? $record;
    }

    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::ulid());
    }

    private function version(): string
    {
        $version = Cache::get(self::VERSION_KEY);

        if ($version === null) {
            $this->flush();
            $version = Cache::get(self::VERSION_KEY);
        }

        return (string) $version;
    }
}
