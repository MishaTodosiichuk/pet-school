<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Data\NewsData;
use App\Models\News;
use App\Repositories\NewsRepository;
use App\Services\BaseService;
use App\Services\Concerns\GeneratesSlugFromTitle;
use App\Services\Concerns\PublishesRecords;
use App\Services\Concerns\RestoresRecords;
use App\Services\Concerns\SavesWithImages;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\LaravelData\Data;

class NewsService extends BaseService implements NewsServiceInterface
{
    use GeneratesSlugFromTitle, PublishesRecords, RestoresRecords;

    /** @use SavesWithImages<NewsData> */
    use SavesWithImages;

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

    public function create(Data $data, array $keptImageIds = [], array $uploads = []): NewsData
    {
        return $this->savingUniqueSlug(fn (): NewsData => $this->createWithImages($data, $keptImageIds, $uploads));
    }

    public function update(Model $model, Data $data, array $keptImageIds = [], array $uploads = [], array $loadedImageIds = []): NewsData
    {
        return $this->savingUniqueSlug(
            fn (): NewsData => $this->updateWithImages($model, $data, $keptImageIds, $uploads, $loadedImageIds),
        );
    }

    public function getPublishedPage(?string $startDate, ?string $endDate, int $perPage = 10): LengthAwarePaginator
    {
        $hasPeriod = ! empty($startDate) && ! empty($endDate);

        return NewsData::collect($this->newsRepository->paginatePublished(
            $hasPeriod ? $this->siteDate($startDate)->startOfDay()->utc() : null,
            $hasPeriod ? $this->siteDate($endDate)->endOfDay()->utc() : null,
            $perPage,
        ));
    }

    /**
     * Дата з фільтра — за часом школи: межі доби рахуються в ньому, а в базі час зберігається в UTC.
     */
    private function siteDate(string $date): Carbon
    {
        return Carbon::parse($date, config('app.display_timezone'));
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

        // IP — персональні дані: у кеш потрапляє лише його HMAC (звичайний хеш IPv4 легко підібрати)
        $key = "viewed_news_{$news->id}_".hash_hmac('sha256', $ip, (string) config('app.key'));

        // add() кладе ключ, лише якщо його ще немає, і робить це атомарно: два одночасні запити з однієї IP
        // не зарахують два перегляди
        if (Cache::add($key, true, now()->addHours(self::VIEW_COOLDOWN_HOURS))) {
            $this->newsRepository->incrementViews($news);
        }
    }

    protected function imageService(): ImageServiceInterface
    {
        return $this->imageService;
    }

    protected function slugExists(string $slug, ?int $exceptId): bool
    {
        return $this->newsRepository->slugExists($slug, $exceptId);
    }
}
