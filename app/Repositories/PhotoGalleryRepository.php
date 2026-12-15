<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PhotoGallery;

class PhotoGalleryRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return PhotoGallery::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'key', 'title'];
    }

    /**
     * Опублікована галерея за ключем з зображеннями; ModelNotFoundException (404), якщо такої немає.
     */
    public function findPublishedByKeyOrFail(string $key): PhotoGallery
    {
        return $this->query()->published()->byKey($key)->with('images')->firstOrFail();
    }

    public function withImages(PhotoGallery $gallery): PhotoGallery
    {
        return $gallery->load('images');
    }
}
