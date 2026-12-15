<?php

declare(strict_types=1);

namespace App\Services\PhotoGallery;

use App\Data\PhotoGalleryData;
use App\Models\PhotoGallery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

interface PhotoGalleryServiceInterface
{
    /**
     * Ключ галереї головного слайдера сайту.
     */
    public const MAIN_SLIDER_KEY = 'main_slider';

    /**
     * Ключ галереї інформаційних сторінок сайту.
     */
    public const PAGE_GALLERY_KEY = 'page_gallery';

    /**
     * @return LengthAwarePaginator<int, PhotoGalleryData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * Галерея з її зображеннями (для форми редагування).
     *
     * @return PhotoGalleryData
     */
    public function show(PhotoGallery $gallery): Data;

    /**
     * Створює галерею й прив'язує до неї вибрані наявні та нові завантажені зображення в заданому порядку.
     *
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @return PhotoGalleryData
     */
    public function create(PhotoGalleryData $data, array $keptImageIds = [], array $uploads = []): Data;

    /**
     * @param  list<int>  $keptImageIds
     * @param  list<UploadedFile>  $uploads
     * @return PhotoGalleryData
     */
    public function update(PhotoGallery $gallery, PhotoGalleryData $data, array $keptImageIds = [], array $uploads = []): Data;

    public function delete(PhotoGallery $gallery): void;

    public function setPublished(PhotoGallery $gallery, bool $publish): void;

    /**
     * Опублікована галерея для сайту за ключем (MAIN_SLIDER_KEY, PAGE_GALLERY_KEY); 404, якщо її немає.
     */
    public function getPublishedByKey(string $key): PhotoGalleryData;
}
