<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class PageData extends Data
{
    /**
     * @param  Collection<int, PageBlockData>|Optional  $blocks  лише коли блоки завантажено (у порядку sort_order)
     * @param  string|null|Optional  $menu_title  лише в списку адмінки: назва пункту меню сторінки (null — пункту немає)
     * @param  bool|Optional  $in_visible_menu  лише в списку адмінки: чи видно цей пункт на сайті
     */
    public function __construct(
        public int|Optional $id,
        public string $title,
        #[DataCollectionOf(PageBlockData::class)]
        public Collection|Optional $blocks,
        public string|null|Optional $menu_title,
        public bool|Optional $in_visible_menu,
    ) {}
}
