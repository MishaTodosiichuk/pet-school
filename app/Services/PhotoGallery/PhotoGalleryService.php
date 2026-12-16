<?php

declare(strict_types=1);

namespace App\Services\PhotoGallery;

use App\Data\PhotoGalleryData;
use App\Repositories\PhotoGalleryRepository;
use App\Services\BaseService;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Data;

class PhotoGalleryService extends BaseService implements PhotoGalleryServiceInterface
{
    public function __construct(
        private readonly PhotoGalleryRepository $photoGalleryRepository,
        private readonly ImageServiceInterface $imageService,
    ) {
        parent::__construct($photoGalleryRepository);
    }

    protected function dataClass(): string
    {
        return PhotoGalleryData::class;
    }

    public function show(Model $model): PhotoGalleryData
    {
        return PhotoGalleryData::from($this->photoGalleryRepository->withImages($model));
    }

    /**
     * Галерея та її зображення зберігаються разом: якщо обробка зображення впала, галерея не створюється.
     */
    public function create(Data $data, array $keptImageIds = [], array $uploads = []): PhotoGalleryData
    {
        return DB::transaction(function () use ($data, $keptImageIds, $uploads): PhotoGalleryData {
            $gallery = $this->photoGalleryRepository->create($this->attributes($data));

            $this->imageService->syncImages($gallery, $keptImageIds, $uploads);

            return PhotoGalleryData::from($gallery);
        });
    }

    public function update(Model $model, Data $data, array $keptImageIds = [], array $uploads = []): PhotoGalleryData
    {
        return DB::transaction(function () use ($model, $data, $keptImageIds, $uploads): PhotoGalleryData {
            $gallery = $this->photoGalleryRepository->update($model, $this->attributes($data));

            $this->imageService->syncImages($gallery, $keptImageIds, $uploads);

            return PhotoGalleryData::from($gallery);
        });
    }

    public function getPublishedByKey(string $key): PhotoGalleryData
    {
        return PhotoGalleryData::from($this->photoGalleryRepository->findPublishedByKeyOrFail($key));
    }
}
