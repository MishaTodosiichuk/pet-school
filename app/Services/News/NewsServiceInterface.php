<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Data\NewsData;
use App\Models\News;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

interface NewsServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, NewsData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * Новина з її зображеннями (для форми редагування).
     *
     * @return NewsData
     */
    public function show(News $news): Data;

    /**
     * Створює новину й прив'язує до неї вибрані наявні та нові завантажені зображення.
     *
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @return NewsData
     */
    public function create(NewsData $data, array $keptImageIds = [], array $uploads = []): Data;

    /**
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @return NewsData
     */
    public function update(News $news, NewsData $data, array $keptImageIds = [], array $uploads = []): Data;

    public function delete(News $news): void;

    public function setPublished(News $news, bool $publish): void;

    /**
     * Сторінка опублікованих новин для сайту; період фільтрує за датою створення включно з обома днями.
     *
     * @return LengthAwarePaginator<int, NewsData>
     */
    public function getPublishedPage(?string $startDate, ?string $endDate, int $perPage = 10): LengthAwarePaginator;

    public function getPublishedBySlug(string $slug): NewsData;

    /**
     * Зараховує перегляд новини: один на IP за період охолодження, лише для опублікованої (інакше 404).
     */
    public function registerView(News $news, string $ip): void;
}
