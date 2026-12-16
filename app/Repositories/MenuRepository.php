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
     * Опубліковані пункти верхнього рівня з опублікованими дочірніми.
     *
     * @return Collection<int, Menu>
     */
    public function publishedRootsWithChildren(): Collection
    {
        return $this->query()
            ->published()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->published()])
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
     * Пункти меню, крім переданого й усіх його нащадків (null — усі пункти).
     *
     * @return Collection<int, Menu>
     */
    public function allExceptSubtree(?int $id): Collection
    {
        return $this->query()
            ->when($id !== null, fn ($query) => $query->whereDescendantOrSelf($id, 'and', true))
            ->get(['id', 'title', 'parent_id']);
    }

    /**
     * Id пункту меню та всіх його нащадків.
     *
     * @return list<int>
     */
    public function subtreeIds(int $id): array
    {
        return $this->query()->whereDescendantOrSelf($id)->pluck('id')->all();
    }
}
