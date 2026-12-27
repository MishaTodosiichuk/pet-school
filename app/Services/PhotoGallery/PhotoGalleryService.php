<?php

declare(strict_types=1);

namespace App\Services\PhotoGallery;

use App\Data\PhotoGalleryData;
use App\Repositories\PhotoGalleryRepository;
use App\Services\BaseService;
use App\Services\Concerns\PublishesRecords;
use App\Services\Concerns\RestoresRecords;
use App\Services\Concerns\SavesUniqueValue;
use App\Services\Concerns\SavesWithImages;
use App\Services\Image\ImageServiceInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

class PhotoGalleryService extends BaseService implements PhotoGalleryServiceInterface
{
    use PublishesRecords, RestoresRecords, SavesUniqueValue;

    /** @use SavesWithImages<PhotoGalleryData> */
    use SavesWithImages;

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

    public function create(Data $data, array $keptImageIds = [], array $uploads = []): PhotoGalleryData
    {
        return $this->savingUniqueKey(fn (): PhotoGalleryData => $this->createWithImages($data, $keptImageIds, $uploads));
    }

    public function update(Model $model, Data $data, array $keptImageIds = [], array $uploads = [], array $loadedImageIds = []): PhotoGalleryData
    {
        return $this->savingUniqueKey(
            fn (): PhotoGalleryData => $this->updateWithImages($model, $data, $keptImageIds, $uploads, $loadedImageIds),
        );
    }

    public function getPublishedByKey(string $key): PhotoGalleryData
    {
        return PhotoGalleryData::from($this->photoGalleryRepository->findPublishedByKeyOrFail($key));
    }

    /**
     * @param  Closure(): PhotoGalleryData  $save
     */
    private function savingUniqueKey(Closure $save): PhotoGalleryData
    {
        return $this->savingUniqueValue('key', 'Цей ключ щойно зайняла інша галерея. Вкажіть інший ключ.', $save);
    }

    protected function imageService(): ImageServiceInterface
    {
        return $this->imageService;
    }
}
