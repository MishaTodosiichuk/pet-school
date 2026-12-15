<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Page;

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
}
