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
use Spatie\LaravelData\Data;

class NewsService extends BaseService implements NewsServiceInterface
{
    use GeneratesSlugFromTitle;

    /**
     * Скільки секунд повторний перегляд з того самого IP не зараховується (Cache::put приймає секунди: 24 хвилини).
     */
    private const VIEW_COOLDOWN_SECONDS = 1440;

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

    protected function attributes(Data $data): array
    {
        return $this->withSlugFromTitle($data->toArray());
    }

    public function show(Model $model): Data
    {
        return NewsData::from($this->newsRepository->withImages($model));
    }

    public function create(Data $data, array $keptImageIds = [], array $uploads = []): Data
    {
        $news = $this->newsRepository->create($this->attributes($data));

        $this->imageService->syncImages($news, $keptImageIds, $uploads);

        return NewsData::from($news);
    }

    public function update(Model $model, Data $data, array $keptImageIds = [], array $uploads = []): Data
    {
        $news = $this->newsRepository->update($model, $this->attributes($data));

        $this->imageService->syncImages($news, $keptImageIds, $uploads);

        return NewsData::from($news);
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

    public function registerView(News $news, string $ip): void
    {
        if (! $news->publish) {
            throw (new ModelNotFoundException)->setModel(News::class, [$news->id]);
        }

        $key = "viewed_news_{$news->id}_{$ip}";

        if (! Cache::has($key)) {
            $this->newsRepository->incrementViews($news);
            Cache::put($key, true, self::VIEW_COOLDOWN_SECONDS);
        }
    }
}
