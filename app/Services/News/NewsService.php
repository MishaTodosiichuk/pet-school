<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Data\NewsData;
use App\Models\News;
use App\Repositories\NewsRepository;
use App\Services\BaseService;
use App\Services\Concerns\GeneratesSlugFromTitle;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Data;

class NewsService extends BaseService implements NewsServiceInterface
{
    use GeneratesSlugFromTitle;

    /**
     * Скільки годин повторний перегляд з того самого IP не зараховується.
     */
    private const VIEW_COOLDOWN_HOURS = 24;

    public function __construct(
        private readonly NewsRepository $newsRepository,
        private readonly ImageServiceInterface $imageService,
    ) {
        parent::__construct($newsRepository);
    }

    protected function dataClass(): string
    {
        return NewsData::class;
    }

    protected function attributes(Data $data, ?Model $model = null): array
    {
        return $this->withSlugFromTitle($data->toArray(), $model);
    }

    public function show(Model $model): NewsData
    {
        return NewsData::from($this->newsRepository->withImages($model));
    }

    /**
     * Новина та її зображення зберігаються разом: якщо обробка зображення впала, новина не створюється (і повторне
     * збереження не дасть дубля зі slug «…-2»).
     */
    public function create(Data $data, array $keptImageIds = [], array $uploads = []): NewsData
    {
        return DB::transaction(function () use ($data, $keptImageIds, $uploads): NewsData {
            $news = $this->newsRepository->create($this->attributes($data));

            $this->imageService->syncImages($news, $keptImageIds, $uploads);

            return NewsData::from($news);
        });
    }

    public function update(Model $model, Data $data, array $keptImageIds = [], array $uploads = []): NewsData
    {
        return DB::transaction(function () use ($model, $data, $keptImageIds, $uploads): NewsData {
            $news = $this->newsRepository->update($model, $this->attributes($data, $model));

            $this->imageService->syncImages($news, $keptImageIds, $uploads);

            return NewsData::from($news);
        });
    }

    public function getPublishedPage(?string $startDate, ?string $endDate, int $perPage = 10): LengthAwarePaginator
    {
        $hasPeriod = ! empty($startDate) && ! empty($endDate);

        return NewsData::collect($this->newsRepository->paginatePublished(
            $hasPeriod ? Carbon::parse($startDate)->startOfDay() : null,
            $hasPeriod ? Carbon::parse($endDate)->endOfDay() : null,
            $perPage,
        ));
    }

    public function getPublishedBySlug(string $slug): NewsData
    {
        return NewsData::from($this->newsRepository->findPublishedBySlugOrFail($slug));
    }

    public function hasPublishedSlug(string $slug): bool
    {
        return $this->newsRepository->publishedSlugExists($slug);
    }

    public function registerView(News $news, string $ip): void
    {
        if (! $news->publish) {
            throw (new ModelNotFoundException)->setModel(News::class, [$news->id]);
        }

        $key = "viewed_news_{$news->id}_{$ip}";

        // add() кладе ключ, лише якщо його ще немає, і робить це атомарно: два одночасні запити з однієї IP
        // не зарахують два перегляди
        if (Cache::add($key, true, now()->addHours(self::VIEW_COOLDOWN_HOURS))) {
            $this->newsRepository->incrementViews($news);
        }
    }

    protected function slugExists(string $slug, ?int $exceptId): bool
    {
        return $this->newsRepository->slugExists($slug, $exceptId);
    }
}
