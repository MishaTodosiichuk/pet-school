<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class PhotoGalleryData extends Data
{
    /**
     * Необов'язкові поля, яких немає у вхідних даних, не потрапляють у toArray() і не змінюють значення в БД.
     *
     * @param  Collection<int, ImageData>|Optional  $images  лише коли зображення завантажено (у порядку sort_order)
     */
    public function __construct(
        public int|Optional $id,
        public string $title,
        public string $key,
        public bool|Optional $publish,
        #[DataCollectionOf(ImageData::class)]
        public Collection|Optional $images,
    ) {}
}
