<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use Illuminate\Support\Carbon;

/**
 * Дата публікації для сайту — за часом школи (app.display_timezone): у базі час зберігається в UTC.
 */
trait FormatsPublishedDate
{
    protected function publishedDate(mixed $createdAt): ?string
    {
        return $createdAt instanceof Carbon
            ? $createdAt->copy()->timezone(config('app.display_timezone'))->format('d.m.Y H:i')
            : null;
    }
}
