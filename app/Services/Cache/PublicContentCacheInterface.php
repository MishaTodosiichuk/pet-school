<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;

/**
 * Кеш вмісту сайту (меню, контакти, інфосторінки, галереї, новини). Будь-яка зміна в адмінці скидає його весь: сторінка
 * складається з кількох записів (пункт меню, блоки, фото), і вибіркове скидання легко щось пропустило б.
 */
interface PublicContentCacheInterface
{
    /**
     * Дані з кешу або з $load. Лише масиви: об'єкти з кешу не відновлюються (cache.serializable_classes). null і
     * завеликі дані не кешуються: вони щоразу беруться з $load.
     *
     * @param  Closure(): ?array<mixed>  $load
     * @return array<mixed>|null
     */
    public function remember(string $key, Closure $load): ?array;

    /**
     * Запис, знайдений за слагом з адреси. MySQL порівнює slug без урахування регістру й кінцевих пробілів, тож
     * кешується лише точна адреса: інших варіантів необмежено багато, і їх може вигадати будь-хто.
     *
     * @param  Closure(): array<string, mixed>  $load  дані запису разом з полем slug
     * @return array<string, mixed>
     */
    public function rememberBySlug(string $prefix, string $slug, Closure $load): array;

    /**
     * Скидає весь кеш вмісту: наступний запит прочитає дані з бази.
     */
    public function flush(): void;
}
