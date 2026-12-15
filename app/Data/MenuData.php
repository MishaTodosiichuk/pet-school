<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class MenuData extends Data
{
    /**
     * Необов'язкові поля, яких немає у вхідних даних, не потрапляють у toArray() і не змінюють значення в БД.
     *
     * @param  Collection<int, MenuData>|Optional  $children  лише коли дочірні пункти завантажено
     */
    public function __construct(
        public int|Optional $id,
        public string $title,
        public string|null|Optional $slug,
        public bool|Optional $publish,
        public int|null|Optional $parent_id,
        public int|null|Optional $page_id,
        #[DataCollectionOf(MenuData::class)]
        public Collection|Optional $children,
    ) {}
}
