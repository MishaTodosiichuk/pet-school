<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

/**
 * Перевірка зайнятості slug для модулів зі slug (меню, новини). Видалені (soft delete) записи теж рахуються, як і
 * в правилі unique валідації.
 */
trait ChecksSlugUniqueness
{
    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()
            ->withTrashed()
            ->where('slug', $slug)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }
}
