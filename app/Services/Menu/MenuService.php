<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Data\MenuData;
use App\Data\OptionData;
use App\Models\Menu;
use App\Repositories\MenuRepository;
use App\Services\BaseService;
use App\Services\Concerns\GeneratesSlugFromTitle;
use App\Services\Concerns\KeepsUnavailableOption;
use App\Services\Concerns\PublishesRecords;
use App\Services\Concerns\RestoresRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class MenuService extends BaseService implements MenuServiceInterface
{
    use GeneratesSlugFromTitle, KeepsUnavailableOption, PublishesRecords, RestoresRecords;

    public function __construct(
        private readonly MenuRepository $menuRepository,
    ) {
        parent::__construct($menuRepository);
    }

    protected function dataClass(): string
    {
        return MenuData::class;
    }

    // Базові CRUD-методи перевизначено лише заради конкретного типу повернення: PHP перевіряє, що віддається MenuData.
    public function show(Model $model): MenuData
    {
        return parent::show($model);
    }

    public function create(Data $data): MenuData
    {
        return $this->savingUniqueSlug(fn (): MenuData => parent::create($data));
    }

    public function update(Model $model, Data $data): MenuData
    {
        return $this->savingUniqueSlug(fn (): MenuData => parent::update($model, $data));
    }

    protected function attributes(Data $data, ?Model $model = null): array
    {
        return $this->withSlugFromTitle($data->toArray(), $model);
    }

    public function getPublishedTree(): Collection
    {
        return MenuData::collect($this->menuRepository->publishedRootsWithChildren(), Collection::class);
    }

    public function getParentOptions(?int $exceptMenuId = null, ?int $currentParentId = null): Collection
    {
        // Пункт із дочірніми лишається верхнього рівня: інакше його дочірні опинилися б на третьому
        $options = $exceptMenuId !== null && $this->hasChildren($exceptMenuId)
            ? collect()
            : $this->menuRepository->rootsExcept($exceptMenuId)
                ->map(fn (Menu $menu) => new OptionData(id: $menu->id, display_name: "{$menu->id} | {$menu->title}"))
                ->toBase();

        // Поточний батько може бути недоступним, коли дерево глибше двох рівнів або батько в кошику
        return $this->withUnavailableCurrent($options, $currentParentId, 'недоступний, оберіть іншого батька');
    }

    public function hasChildren(int $menuId): bool
    {
        return $this->menuRepository->hasChildren($menuId);
    }

    public function canBeRestored(Menu $menu): bool
    {
        return $menu->parent_id === null || $this->menuRepository->isRoot($menu->parent_id);
    }

    public function hasPublishedSlug(string $slug): bool
    {
        return $this->menuRepository->publishedSlugExists($slug);
    }

    public function getWithPublishedPageBySlug(string $slug): MenuData
    {
        return MenuData::from($this->menuRepository->findPublishedBySlugWithPublishedPageBlocksOrFail($slug));
    }

    protected function slugExists(string $slug, ?int $exceptId): bool
    {
        return $this->menuRepository->slugExists($slug, $exceptId);
    }
}
