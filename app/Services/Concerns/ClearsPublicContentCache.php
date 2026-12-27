<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use App\Services\Cache\PublicContentCacheInterface;
use Illuminate\Support\Facades\DB;

/**
 * Для сервісів, записи яких показує сайт: зміна запису скидає кеш вмісту сайту.
 */
trait ClearsPublicContentCache
{
    /**
     * Лише після коміту: до нього інший запит прочитав би з бази ще старі дані й поклав їх у новий кеш.
     */
    protected function contentChanged(): void
    {
        DB::afterCommit(fn () => $this->contentCache()->flush());
    }

    abstract protected function contentCache(): PublicContentCacheInterface;
}
