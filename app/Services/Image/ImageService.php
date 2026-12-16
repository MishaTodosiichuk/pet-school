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
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ImageService extends BaseService implements ImageServiceInterface
{
    /**
     * Найбільша сторона зменшеної копії: для слайдера на головній і широких екранів.
     */
    private const THUMB_MAX_SIDE = 1024;

    /**
     * Ширина малої копії для srcset: картки й сітка фото обрізаються (object-fit: cover), тож важить ширина. 720px
     * покривають мобільну картку на екрані 2x і десктопну (281px) на 2x.
     */
    private const THUMB_SMALL_MAX_WIDTH = 720;

    private const THUMB_QUALITY = 78;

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
        $previousIds = $this->imageRepository->idsOfOwner($owner);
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
                ...$this->storeThumb("{$directory}/{$filename}"),
            ])->id;
        }

        $imageIds = array_map(intval(...), array_merge($keptImageIds, $uploadedIds));

        $this->imageRepository->syncToOwner($owner, $imageIds);

        $this->deleteOrphans(array_values(array_diff($previousIds, $imageIds)));
    }

    public function optimizeStoredImages(): int
    {
        $optimized = 0;

        foreach ($this->imageRepository->uploadedWithoutThumbs() as $image) {
            $path = $this->publicDiskPath($image->url);

            if ($path === null || ! Storage::disk('public')->exists($path)) {
                continue;
            }

            $this->imageRepository->update($image, $this->storeThumb($path));
            $optimized++;
        }

        return $optimized;
    }

    /**
     * Створює поряд з оригіналом зменшені WebP-копії ({ім'я}-thumb.webp і {ім'я}-thumb-small.webp) і повертає
     * атрибути для запису зображення: розміри оригіналу (з урахуванням EXIF-орієнтації) і URL копій.
     *
     * @return array{width: int, height: int, thumb_url: string, thumb_small_url: string}
     */
    private function storeThumb(string $path): array
    {
        $disk = Storage::disk('public');

        $image = ImageManager::usingDriver(Driver::class)->decodePath($disk->path($path));
        $width = $image->width();
        $height = $image->height();

        $basePath = preg_replace('/\.[^.\/]+$/', '', $path);
        $thumbPath = $basePath.'-thumb.webp';
        $thumbSmallPath = $basePath.'-thumb-small.webp';

        // scaleDown змінює зображення на місці, тож мала копія робиться з уже зменшеної, а не з оригіналу
        $disk->put(
            $thumbPath,
            $image->scaleDown(self::THUMB_MAX_SIDE, self::THUMB_MAX_SIDE)
                ->encodeUsingFormat(Format::WEBP, quality: self::THUMB_QUALITY)
                ->toString()
        );

        $disk->put(
            $thumbSmallPath,
            $image->scaleDown(width: self::THUMB_SMALL_MAX_WIDTH)
                ->encodeUsingFormat(Format::WEBP, quality: self::THUMB_QUALITY)
                ->toString()
        );

        return [
            'width' => $width,
            'height' => $height,
            'thumb_url' => Storage::url($thumbPath),
            'thumb_small_url' => Storage::url($thumbSmallPath),
        ];
    }

    /**
     * Шлях на диску public для URL завантаженого через адмінку файлу (/storage/uploads/...), інакше null.
     */
    private function publicDiskPath(?string $url): ?string
    {
        return $url !== null && preg_match('#/storage/(uploads/.+)$#', $url, $matches) ? $matches[1] : null;
    }

    /**
     * Відв'язані зображення, які більше ніде не використовуються, видаляються з бази й диска: бібліотеки зображень
     * в адмінці немає, тож інакше вони лишалися б на диску й серед випадкових зображень на сайті.
     *
     * @param  list<int>  $detachedIds
     */
    private function deleteOrphans(array $detachedIds): void
    {
        if ($detachedIds === []) {
            return;
        }

        foreach ($this->imageRepository->orphanedAmong($detachedIds) as $image) {
            $this->imageRepository->delete($image);

            // Файли лежать на диску public лише для завантажених через адмінку зображень (/storage/uploads/...)
            if ($image->disk === 'public') {
                $paths = array_filter([
                    $this->publicDiskPath($image->url),
                    $this->publicDiskPath($image->thumb_url),
                    $this->publicDiskPath($image->thumb_small_url),
                ]);

                Storage::disk('public')->delete($paths);
            }
        }
    }
}
