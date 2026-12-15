<?php

namespace App\Actions\News;

use App\Actions\BaseCrudAction;
use App\Models\News;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CrudNewsAction extends BaseCrudAction
{
    public function __construct(private readonly ImageServiceInterface $imageService)
    {
        parent::__construct(
            routePrefix: 'admin.news',
            modelClass: News::class,
            searchableColumns: ['id', 'title']
        );
    }

    protected function processData(array $data): array
    {
        if (! empty($data['title']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        unset($data['images'], $data['images_uploads']);

        return $data;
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
