<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Data\MenuData;
use App\Data\OptionData;
use App\Models\Menu;
use App\Repositories\MenuRepository;
use App\Repositories\PageRepository;
use App\Services\BaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

class MenuService extends BaseService implements MenuServiceInterface
{
    public function __construct(
        private readonly MenuRepository $menuRepository,
        private readonly PageRepository $pageRepository,
    ) {
        parent::__construct($menuRepository);
    }

    protected function dataClass(): string
    {
        return MenuData::class;
    }

    /**
     * Порожній slug будується з назви пункту.
     */
    protected function attributes(Data $data): array
    {
        $attributes = $data->toArray();

        if (empty($attributes['slug'])) {
            $attributes['slug'] = Str::slug($attributes['title']);
        }

        return $attributes;
    }

    public function getPublishedTree(): Collection
    {
        return MenuData::collect($this->menuRepository->publishedRootsWithChildren(), Collection::class);
    }

    public function getParentOptions(?int $exceptMenuId = null): Collection
    {
        // Дочірні пункти позначаються префіксом «_», щоб у списку було видно вкладеність.
        return $this->menuRepository->allExcept($exceptMenuId)
            ->map(fn (Menu $menu) => new OptionData(
                id: $menu->id,
                display_name: ($menu->parent_id ? '_ ' : '')."{$menu->id} | {$menu->title}",
            ))
            ->toBase();
    }

    public function getPageOptions(): Collection
    {
        return $this->pageRepository->all(['id', 'title'])
            ->map(fn ($page) => new OptionData(id: $page->id, display_name: "{$page->id} | {$page->title}"))
            ->toBase();
    }

    public function findLinkedPageId(Menu $menu): ?int
    {
        if ($menu->page_id === null) {
            return null;
        }

        return $this->pageRepository->find($menu->page_id)?->id;
    }
}
