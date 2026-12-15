<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\News;
use App\Models\PhotoGallery;
use App\Repositories\ImageRepository;
use App\Services\BaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService extends BaseService implements ImageServiceInterface
{
    public function __construct(private readonly ImageRepository $imageRepository)
    {
        parent::__construct($imageRepository);
    }

    protected function dataClass(): string
    {
        return ImageData::class;
    }

    public function getRandomImages(int $limit = 10): Collection
    {
        return ImageData::collect($this->imageRepository->random($limit), Collection::class);
    }

    public function syncImages(News|PhotoGallery $owner, array $keptImageIds, array $uploads): void
    {
        $uploadedIds = [];

        // Тека за uuid власника: публічний URL зображення не розкриває його id.
        $directory = "uploads/{$owner->getTable()}/{$owner->uuid}";

        foreach ($uploads as $file) {
            // Розширення — за вмістом (валідація пропускає лише jpg/png/webp), а не від клієнта: PNG з іменем x.html
            // інакше ліг би як .html і відкривався б на домені сайту.
            $filename = Str::uuid().'.'.$file->extension();

            Storage::disk('public')->putFileAs($directory, $file, $filename);

            $uploadedIds[] = $this->imageRepository->create([
                'url' => Storage::url("{$directory}/{$filename}"),
                'alt' => $owner->title ?? $filename,
                'disk' => 'public',
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ])->id;
        }

        $this->imageRepository->syncToOwner($owner, array_merge($keptImageIds, $uploadedIds));
    }
}
