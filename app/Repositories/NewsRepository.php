<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\News;
use App\Repositories\Concerns\ChecksSlugUniqueness;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class NewsRepository extends BaseRepository
{
    use ChecksSlugUniqueness;

    protected function modelClass(): string
    {
        return News::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'title'];
    }

    /**
     * Опубліковані новини з зображеннями, найновіші першими; за наявності періоду — лише створені в ньому.
     */
    public function paginatePublished(?Carbon $from, ?Carbon $to, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->published()
            ->with('images')
            ->when($from && $to, fn ($query) => $query->whereBetween('created_at', [$from, $to]))
            ->latest()
            // Однаковий час створення не має переставляти новини між сторінками
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Опублікована новина за слагом з зображеннями; ModelNotFoundException (404), якщо такої немає.
     */
    public function findPublishedBySlugOrFail(string $slug): News
    {
        return $this->query()->where('slug', $slug)->published()->with('images')->firstOrFail();
    }

    public function publishedSlugExists(string $slug): bool
    {
        return $this->query()->where('slug', $slug)->published()->exists();
    }

    public function withImages(News $news): News
    {
        return $news->load('images');
    }

    /**
     * Кількість переглядів новин за їхніми id.
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    public function viewsCounts(array $ids): array
    {
        return $this->query()->whereKey($ids)->pluck('views_count', 'id')->all();
    }

    public function incrementViews(News $news): void
    {
        $news->increment('views_count');
    }
}
