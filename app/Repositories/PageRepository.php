<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Database\Eloquent\Collection;

class PageRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return Page::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'title'];
    }

    public function withBlocks(Page $page): Page
    {
        return $page->load('blocks');
    }

    /**
     * @return Collection<int, PageBlock>
     */
    public function blocksOf(Page $page): Collection
    {
        return $page->blocks()->get();
    }

    public function deleteBlocks(Page $page): void
    {
        $page->blocks()->delete();
    }

    public function createBlock(Page $page, array $attributes): PageBlock
    {
        return $page->blocks()->create($attributes);
    }
}
