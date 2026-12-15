<?php

namespace App\Actions\PhotoGallery;

use App\Actions\BaseCrudAction;
use App\Models\PhotoGallery;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Database\Eloquent\Model;

class CrudPhotoGalleryAction extends BaseCrudAction
{
    public function __construct(private readonly ImageServiceInterface $imageService)
    {
        parent::__construct(
            routePrefix: 'admin.gallery',
            modelClass: PhotoGallery::class,
            searchableColumns: ['id', 'key', 'title']
        );
    }

    protected function afterStore(Model $model, array $data): void
    {
        $this->imageService->syncImages($model, $data['images'] ?? [], $data['images_uploads'] ?? []);
    }

    protected function afterUpdate(Model $model, array $data): void
    {
        $this->imageService->syncImages($model, $data['images'] ?? [], $data['images_uploads'] ?? []);
    }
}
