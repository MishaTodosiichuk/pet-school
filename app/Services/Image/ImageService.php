<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\News;
use App\Models\PhotoGallery;
use App\Repositories\ImageRepository;
use App\Services\BaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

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
        $storedPaths = [];

        // Тека за uuid власника: публічний URL зображення не розкриває його id.
        $directory = "uploads/{$owner->getTable()}/{$owner->uuid}";

        try {
            foreach ($uploads as $file) {
                // Розширення — за вмістом (валідація пропускає лише jpg/png/webp), а не від клієнта: PNG з іменем
                // x.html інакше ліг би як .html і відкривався б на домені сайту.
                $path = "{$directory}/".Str::uuid().'.'.$file->extension();

                // Шляхи реєструються до запису: файл, записаний перед збоєм, теж буде прибрано
                array_push($storedPaths, $path, ...$this->thumbPaths($path));

                Storage::disk('public')->putFileAs($directory, $file, basename($path));

                $thumb = $this->storeThumb($path);

                $uploadedIds[] = $this->imageRepository->create([
                    'url' => Storage::url($path),
                    'alt' => $owner->title ?? basename($path),
                    'disk' => 'public',
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    ...$thumb,
                ])->id;
            }

            $imageIds = array_map(intval(...), array_merge($keptImageIds, $uploadedIds));

            $this->imageRepository->syncToOwner($owner, $imageIds);

            $this->deleteOrphans(array_values(array_diff($previousIds, $imageIds)));
        } catch (Throwable $exception) {
            // Файли цього виклику не мають лишитися на диску без запису: транзакція викликача відкотить і записи
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }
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
     * атрибути для запису зображення: розміри оригіналу (з урахуванням EXIF-орієнтації), URL і фактичні ширини копій
     * (для srcset на сайті).
     *
     * @return array{width: int, height: int, thumb_url: string, thumb_small_url: string, thumb_width: int, thumb_small_width: int}
     */
    private function storeThumb(string $path): array
    {
        $disk = Storage::disk('public');

        $image = ImageManager::usingDriver(Driver::class)->decodePath($disk->path($path));
        $width = $image->width();
        $height = $image->height();

        [$thumbPath, $thumbSmallPath] = $this->thumbPaths($path);

        // scaleDown змінює зображення на місці, тож мала копія робиться з уже зменшеної, а не з оригіналу
        $image->scaleDown(self::THUMB_MAX_SIDE, self::THUMB_MAX_SIDE);
        $thumbWidth = $image->width();
        $disk->put($thumbPath, $image->encodeUsingFormat(Format::WEBP, quality: self::THUMB_QUALITY)->toString());

        $image->scaleDown(width: self::THUMB_SMALL_MAX_WIDTH);
        $thumbSmallWidth = $image->width();
        $disk->put($thumbSmallPath, $image->encodeUsingFormat(Format::WEBP, quality: self::THUMB_QUALITY)->toString());

        return [
            'width' => $width,
            'height' => $height,
            'thumb_url' => Storage::url($thumbPath),
            'thumb_small_url' => Storage::url($thumbSmallPath),
            'thumb_width' => $thumbWidth,
            'thumb_small_width' => $thumbSmallWidth,
        ];
    }

    /**
     * Шляхи копій поряд з оригіналом: {ім'я}-thumb.webp і {ім'я}-thumb-small.webp.
     *
     * @return array{string, string}
     */
    private function thumbPaths(string $path): array
    {
        $basePath = preg_replace('/\.[^.\/]+$/', '', $path);

        return [$basePath.'-thumb.webp', $basePath.'-thumb-small.webp'];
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
     * в адмінці немає, тож інакше вони лишалися б на диску й серед випадкових зображень на сайті. Файли видаляються
     * лише після коміту транзакції викликача: якщо збереження відкотиться, запис повернеться разом із файлом.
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

                DB::afterCommit(fn () => Storage::disk('public')->delete($paths));
            }
        }
    }
}
