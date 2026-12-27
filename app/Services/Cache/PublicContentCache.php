<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Скидання — це нова версія: запис зі старою вважається відсутнім. Версія читається до запиту в базу, тож дані, прочитані
 * до зміни, а записані в кеш після неї, лягають зі старою версією й нікому не потрапляють. Версія лежить у значенні, а не в
 * ключі: новий запис замінює старий, і таблиця cache не росте з кожною зміною в адмінці.
 */
class PublicContentCache implements PublicContentCacheInterface
{
    private const VERSION_KEY = 'public_content_version';

    /**
     * Скільки секунд живе запис: обмежує наслідки змін у базі повз адмінку.
     */
    private const TTL_SECONDS = 3600;

    /**
     * Найбільший розмір даних одного запису. Звичайна сторінка значно менша, а сторінка зі старими фото base64 може не
     * вміститися в колонку cache.value (16 МБ) чи в max_allowed_packet, і помилка запису закрила б її для відвідувачів.
     */
    private const MAX_BYTES = 1024 * 1024;

    public function remember(string $key, Closure $load): ?array
    {
        // Хеш — бо слаг буває до 255 символів, а це вже межа всього ключа в таблиці cache
        $key = 'public_content:'.hash('xxh128', $key);
        // Версія й дані — одним запитом до таблиці cache
        [self::VERSION_KEY => $version, $key => $cached] = Cache::many([self::VERSION_KEY, $key]);
        $version ??= $this->newVersion();

        if (($cached['version'] ?? null) === $version) {
            return $cached['data'];
        }

        $data = $load();

        if ($data !== null && strlen(serialize($data)) <= self::MAX_BYTES) {
            Cache::put($key, ['version' => $version, 'data' => $data], self::TTL_SECONDS);
        }

        return $data;
    }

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

    /**
     * Версії ще немає (перший запит або таблицю cache очищено). Читається ще раз: одночасний запит міг записати свою.
     */
    private function newVersion(): string
    {
        $this->flush();

        return (string) Cache::get(self::VERSION_KEY);
    }
}
