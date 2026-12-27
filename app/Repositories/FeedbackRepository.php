<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Feedback;
use Illuminate\Support\Carbon;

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

    /**
     * Остаточно видаляє записи, які потрапили в «Видалені» до вказаного часу.
     */
    public function forceDeleteTrashedBefore(Carbon $moment): int
    {
        return $this->query()->onlyTrashed()->where('deleted_at', '<', $moment)->forceDelete();
    }
}
