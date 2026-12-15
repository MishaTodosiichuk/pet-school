<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Feedback;

class FeedbackRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return Feedback::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'name', 'email'];
    }
}
