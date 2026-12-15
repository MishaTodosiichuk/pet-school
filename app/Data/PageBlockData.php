<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class PageBlockData extends Data
{
    /**
     * Динамічний блок інформаційної сторінки; file — шлях на диску public.
     */
    public function __construct(
        public int|Optional $id,
        public string|Optional $uuid,
        public ?string $title,
        public ?string $text,
        public ?string $file,
        public bool $publish,
        public int $sort_order,
        public Carbon|null|Optional $created_at,
    ) {}
}
