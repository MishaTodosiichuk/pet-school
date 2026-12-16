<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class ImageData extends Data
{
    public function __construct(
        public int|Optional $id,
        public string $url,
        public ?string $thumb_url,
        public ?string $thumb_small_url,
        public ?int $thumb_width,
        public ?int $thumb_small_width,
        public ?string $alt,
        public ?int $width,
        public ?int $height,
    ) {}
}
