<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Data\NewsData;
use App\Models\News;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface NewsServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, NewsData>
     */
    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator;

    /**
     * Новина з її зображеннями (для форми редагування).
     */
    public function show(News $news): NewsData;

    /**
     * Створює новину й прив'язує до неї вибрані наявні та нові завантажені зображення.
     *
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     */
    public function create(NewsData $data, array $keptImageIds = [], array $uploads = []): NewsData;

    /**
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @param  list<int>  $loadedImageIds  зображення, з якими форму відкрили: відв'язуються лише вони
     */
    public function update(News $news, NewsData $data, array $keptImageIds = [], array $uploads = [], array $loadedImageIds = []): NewsData;

    public function delete(News $news): void;

    /**
     * Повертає видалений запис зі списку «Видалені» в адмінці.
     */
    public function restore(News $news): void;

    public function setPublished(News $news, bool $publish): void;

    /**
     * Сторінка опублікованих новин для сайту; період фільтрує за датою створення включно з обома днями.
     *
     * @return LengthAwarePaginator<int, NewsData>
     */
    public function getPublishedPage(?string $startDate, ?string $endDate, int $perPage = 10): LengthAwarePaginator;

    public function getPublishedBySlug(string $slug): NewsData;

    /**
     * Чи є опублікована новина з таким slug (для статусу 404 сторінки сайту).
     */
    public function hasPublishedSlug(string $slug): bool;

    /**
     * Зараховує перегляд новини: один на IP за період охолодження, лише для опублікованої (інакше 404).
     */
    public function registerView(News $news, string $ip): void;
}
