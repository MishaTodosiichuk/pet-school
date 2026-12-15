<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return Menu::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'title'];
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
     * Пункт меню за слагом зі сторінкою та її опублікованими блоками; ModelNotFoundException (404), якщо такого немає.
     */
    public function findBySlugWithPublishedPageBlocksOrFail(string $slug): Menu
    {
        return $this->query()
            ->where('slug', $slug)
            ->with(['page.blocks' => fn ($query) => $query->published()->orderBy('sort_order')])
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Menu>
     */
    public function allExcept(?int $id): Collection
    {
        return $this->query()
            ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
            ->get(['id', 'title', 'parent_id']);
    }
}
