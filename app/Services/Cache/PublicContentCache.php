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
 * Скидання — це нова версія в ключах. Версія читається до запиту в базу, тож дані, прочитані до зміни, а записані в кеш
 * після неї, лягають під стару версію й нікому не потрапляють.
 */
class PublicContentCache
{
    private const VERSION_KEY = 'public_content_version';

    /**
     * Скільки секунд живе запис: за цей час зникають записи старих версій.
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
        // Хеш — бо слаг буває до 255 символів, а це вже межа всього ключа в таблиці cache
        $key = "public_content:{$this->version()}:".hash('xxh128', $key);
        $data = Cache::get($key);

        if ($data === null) {
            $data = $load();

            if ($data !== null) {
                Cache::put($key, $data, self::TTL_SECONDS);
            }
        }

        return $data;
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
