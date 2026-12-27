<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Database\Eloquent\Builder;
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

    protected function listQuery(): Builder
    {
        return $this->query()->with([
            'menus.parent',
            'menus.children' => fn ($query) => $query->published(),
        ]);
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

    public function createBlock(Page $page, array $attributes): PageBlock
    {
        return $page->blocks()->create($attributes);
    }

    public function updateBlock(PageBlock $block, array $attributes): PageBlock
    {
        $block->update($attributes);

        return $block;
    }

    public function deleteBlock(PageBlock $block): void
    {
        $block->delete();
    }
}
