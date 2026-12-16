<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class NewsData extends Data
{
    /**
     * Необов'язкові поля, яких немає у вхідних даних, не потрапляють у toArray() і не змінюють значення в БД.
     *
     * @param  Collection<int, ImageData>|Optional  $images  лише коли зображення завантажено
     */
    public function __construct(
        public int|Optional $id,
        public string $title,
        public string|null|Optional $slug,
        public string $description,
        public bool|Optional $publish,
        public int|Optional $views_count,
        public Carbon|null|Optional $created_at,
        #[DataCollectionOf(ImageData::class)]
        public Collection|Optional $images,
    ) {}
}
