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
     * @return Collection<int, Menu>
     */
    public function allExcept(?int $id): Collection
    {
        return $this->query()
            ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
            ->get(['id', 'title', 'parent_id']);
    }
}
