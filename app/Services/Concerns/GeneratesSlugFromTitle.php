<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use Illuminate\Support\Str;

/**
 * Бізнес-правило модулів зі слагом (меню, новини): порожній slug будується з назви.
 */
trait GeneratesSlugFromTitle
{
    protected function withSlugFromTitle(array $attributes): array
    {
        if (empty($attributes['slug'])) {
            $attributes['slug'] = Str::slug($attributes['title']);
        }

        return $attributes;
    }
}
