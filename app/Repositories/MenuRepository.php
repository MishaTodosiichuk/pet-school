<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Menu;
use App\Repositories\Concerns\ChecksSlugUniqueness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository extends BaseRepository
{
    use ChecksSlugUniqueness;

    protected function modelClass(): string
    {
        return Menu::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'title'];
    }

    /**
     * Список меню в адмінці — деревом (nestedset): дочірні пункти одразу під батьківським.
     */
    protected function applyListOrder(Builder $query): void
    {
        $query->defaultOrder();
    }

    /**
     * Опубліковані пункти верхнього рівня з опублікованими дочірніми, у порядку дерева (nestedset), як в адмінці.
     *
     * @return Collection<int, Menu>
     */
    public function publishedRootsWithChildren(): Collection
    {
        return $this->query()
            ->published()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->published()->defaultOrder()])
            ->defaultOrder()
            ->get();
    }

    /**
     * Опублікований пункт меню за слагом зі сторінкою та її опублікованими блоками; ModelNotFoundException (404), якщо
     * такого немає або його знято з публікації.
     */
    public function findPublishedBySlugWithPublishedPageBlocksOrFail(string $slug): Menu
    {
        return $this->query()
            ->published()
            ->where('slug', $slug)
            ->with(['page.blocks' => fn ($query) => $query->published()])
            ->firstOrFail();
    }

    public function publishedSlugExists(string $slug): bool
    {
        return $this->query()->published()->where('slug', $slug)->exists();
    }

    /**
     * Пункти верхнього рівня, крім переданого (null — усі), у порядку дерева.
     *
     * @return Collection<int, Menu>
     */
    public function rootsExcept(?int $id): Collection
    {
        return $this->query()
            ->whereNull('parent_id')
            ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
            ->defaultOrder()
            ->get(['id', 'title']);
    }

    /**
     * Пункт меню за id разом із тими, що в кошику (null — такого немає): лише id і назва.
     */
    public function findWithTrashed(int $id): ?Menu
    {
        return $this->query()->withTrashed()->find($id, ['id', 'title']);
    }

    /**
     * Лише не видалені дочірні: рівень видаленого перевіряється під час його відновлення ({@see isRoot()}).
     */
    public function hasChildren(int $id): bool
    {
        return $this->query()->where('parent_id', $id)->exists();
    }

    /**
     * Чи є невидалений пункт верхнього рівня з таким id.
     */
    public function isRoot(int $id): bool
    {
        return $this->query()->whereKey($id)->whereNull('parent_id')->exists();
    }
}
