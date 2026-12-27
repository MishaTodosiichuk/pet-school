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
