<?php

declare(strict_types=1);

namespace App\Services\Image;

use App\Data\ImageData;
use App\Models\Image;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PhotoGallery;
use App\Repositories\ImageRepository;
use App\Services\BaseService;
use App\Services\Cache\PublicContentCacheInterface;
use App\Services\Concerns\ClearsPublicContentCache;
use App\Support\HtmlText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\ImageDecoderException;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;
use Throwable;

class ImageService extends BaseService implements ImageServiceInterface
{
    use ClearsPublicContentCache;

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

    /**
     * Якість оригіналу, який перезаписується без метаданих.
     */
    private const ORIGINAL_QUALITY = 90;

    /**
     * Тека фото з текстів блоків інфосторінок на диску public.
     */
    private const EDITOR_IMAGES_DIRECTORY = 'uploads/page-blocks';

    /**
     * Скільки днів невикористане фото з редактора чекає на збереження форми.
     */
    private const UNUSED_EDITOR_IMAGE_DAYS = 2;

    /**
     * Ознаки метаданих (EXIF, XMP, IPTC) у вмісті JPEG, PNG і WebP: серед них бувають координати зйомки.
     */
    private const METADATA_MARKERS = ["Exif\0\0", 'eXIf', 'EXIF', 'Raw profile type', 'x:xmpmeta', 'XML:com.adobe.xmp', 'Photoshop 3.0'];

    public function __construct(
        private readonly ImageRepository $imageRepository,
        private readonly PublicContentCacheInterface $contentCache,
    ) {
        parent::__construct($imageRepository);
    }

    protected function dataClass(): string
    {
        return ImageData::class;
    }

    protected function contentCache(): PublicContentCacheInterface
    {
        return $this->contentCache;
    }

    public function getRandomImages(int $limit = 10): Collection
    {
        return ImageData::collect($this->imageRepository->randomPublished($limit), Collection::class);
    }

    public function syncImages(News|PhotoGallery $owner, array $keptImageIds, array $uploads, array $loadedImageIds = []): void
    {
        $keptImageIds = array_map(intval(...), $keptImageIds);
        $previousIds = $this->imageRepository->idsOfOwner($owner);
        // Додані після відкриття форми: у ній їх не було, тож прибрати їх адмін не міг
        $addedMeanwhile = array_diff($previousIds, $loadedImageIds, $keptImageIds);

        // Тека за uuid власника: публічний URL зображення не розкриває його id.
        $directory = "uploads/{$owner->getTable()}/{$owner->uuid}";

        // Власна транзакція (у транзакції викликача — savepoint): записи зображень відкочуються разом з файлами,
        // навіть якщо викликач транзакцію не відкрив
        DB::transaction(function () use ($owner, $keptImageIds, $uploads, $previousIds, $addedMeanwhile, $directory): void {
            $storedPaths = [];
            $uploadedIds = [];

            // Файли не мають лишитися на диску без запису: прибираються і після збою тут, і коли згодом відкочується
            // транзакція викликача
            DB::afterRollBack(function () use (&$storedPaths): void {
                Storage::disk('public')->delete($storedPaths);
            });

            foreach ($uploads as $file) {
                $uploadedIds[] = $this->storeUpload($file, $directory, 'images_uploads', $owner->title, $storedPaths)->id;
            }

            $imageIds = array_merge($keptImageIds, $addedMeanwhile, $uploadedIds);

            $this->imageRepository->syncToOwner($owner, $imageIds);

            $this->deleteUnused(array_values(array_diff($previousIds, $imageIds)));
        });
    }

    public function storeEditorImage(UploadedFile $file): ImageData
    {
        return DB::transaction(function () use ($file): ImageData {
            $storedPaths = [];

            DB::afterRollBack(function () use (&$storedPaths): void {
                Storage::disk('public')->delete($storedPaths);
            });

            return ImageData::from($this->storeUpload($file, self::EDITOR_IMAGES_DIRECTORY, 'image', null, $storedPaths));
        });
    }

    public function editorImageIds(array $sources): array
    {
        $urls = [];

        foreach ($sources as $source) {
            $parts = parse_url($source) ?: [];
            $isRelative = ! isset($parts['scheme']) && ! isset($parts['host']);
            // Скопійоване в редакторі фото браузер вставляє з повною адресою цього ж сайту
            $isSameSite = in_array($parts['scheme'] ?? null, ['http', 'https'], true)
                && ($parts['host'] ?? null) === request()->getHost();

            if ($isRelative || $isSameSite) {
                $urls[$source] = $parts['path'] ?? '';
            }
        }

        $prefix = $this->editorImagesUrl();
        $urls = array_filter($urls, fn (string $url): bool => str_starts_with($url, $prefix));
        $ids = $this->imageRepository->idsByThumbUrl(array_values($urls));

        return array_filter(array_map(fn (string $url): ?int => $ids[$url] ?? null, $urls));
    }

    public function withRelativeImageUrls(?string $html): ?string
    {
        $prefix = preg_quote($this->editorImagesUrl(), '#');

        return $html === null ? null : (preg_replace(
            '#(<img\b[^>]*?\ssrc\s*=\s*["\']?)https?://[^/"\'\s>]+(?='.$prefix.')#i',
            '$1',
            $html,
            // null — вичерпано pcre.backtrack_limit (старе фото base64): текст не має зникнути
        ) ?? $html);
    }

    public function pageImageIds(Page $page): array
    {
        return $this->imageRepository->idsOfPageBlocks($page);
    }

    public function syncBlockImages(PageBlock $block): void
    {
        $ids = $this->editorImageIds(HtmlText::sources($block->text, 'img'));

        $this->imageRepository->syncToBlock($block, array_values(array_unique($ids)));
    }

    public function pruneUnusedEditorImages(): int
    {
        $ids = $this->imageRepository
            ->unusedUploadedBefore($this->editorImagesUrl(), now()->subDays(self::UNUSED_EDITOR_IMAGE_DAYS))
            ->modelKeys();

        DB::transaction(fn () => $this->deleteUnused($ids));

        return count($ids);
    }

    public function updateAltAfterRename(News|PhotoGallery $owner, string $previousTitle): void
    {
        if ($owner->title !== $previousTitle) {
            $this->imageRepository->replaceAltOfOwner($owner, $previousTitle, $owner->title);
        }
    }

    public function optimizeStoredImages(bool $retryFailed = false): int
    {
        $optimized = 0;

        foreach ($this->imageRepository->uploadedWithoutThumbs($retryFailed) as $image) {
            $path = $this->publicDiskPath($image->url);

            if ($path === null || ! Storage::disk('public')->exists($path)) {
                continue;
            }

            // Пошкоджений оригінал чи збій GD не зупиняє обробку решти: помилка йде в лог, зображення лишається без
            // копій (сайт показує його без srcset) і позначається, щоб наступні запуски його пропускали
            try {
                $attributes = $this->existingThumbWidths($image, $path) ?? $this->storeThumb($path);
                $this->imageRepository->update($image, [...$attributes, 'thumbs_failed_at' => null]);
                $optimized++;
            } catch (Throwable $exception) {
                report($exception);
                $this->imageRepository->update($image, ['thumbs_failed_at' => now()]);
            }
        }

        // Сайт віддає адреси й ширини копій
        $this->contentChanged();

        return $optimized;
    }

    public function stripStoredMetadata(): int
    {
        $stripped = 0;

        foreach ($this->imageRepository->uploaded() as $image) {
            $path = $this->publicDiskPath($image->url);

            if ($path === null || ! Storage::disk('public')->exists($path) || ! $this->hasMetadata($path)) {
                continue;
            }

            try {
                $this->imageRepository->update($image, $this->storeThumb($path));
                $stripped++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $this->contentChanged();

        return $stripped;
    }

    /**
     * Зберігає файл з копіями й створює запис зображення.
     *
     * @param  string  $errorField  поле форми для помилки, якщо файл не розпакувався
     * @param  list<string>  $storedPaths  сюди додаються шляхи файлів, які треба прибрати після відкату транзакції
     */
    private function storeUpload(UploadedFile $file, string $directory, string $errorField, ?string $alt, array &$storedPaths): Image
    {
        $this->restartTimeLimit();

        // Розширення — за вмістом (валідація пропускає лише jpg/png/webp), а не від клієнта: PNG з іменем
        // x.html інакше ліг би як .html і відкривався б на домені сайту.
        $path = "{$directory}/".Str::uuid().'.'.$file->extension();

        // Шляхи реєструються до запису: файл, записаний перед збоєм, теж буде прибрано
        array_push($storedPaths, $path, ...$this->thumbPaths($path));

        Storage::disk('public')->putFileAs($directory, $file, basename($path));

        // Правила image і mimes перевіряють лише тип: анімований WebP чи обрізаний PNG GD не розпаковує
        try {
            $thumb = $this->storeThumb($path);
        } catch (ImageDecoderException) {
            throw ValidationException::withMessages([
                $errorField => "Фото «{$file->getClientOriginalName()}» пошкоджене або анімоване. Збережіть його як звичайний JPG чи PNG.",
            ]);
        }

        return $this->imageRepository->create([
            'url' => Storage::disk('public')->url($path),
            'alt' => $alt ?? basename($path),
            'disk' => 'public',
            'mime_type' => $file->getMimeType(),
            ...$thumb,
        ]);
    }

    /**
     * Початок адреси фото з текстів блоків.
     */
    private function editorImagesUrl(): string
    {
        return Storage::disk('public')->url(self::EDITOR_IMAGES_DIRECTORY).'/';
    }

    /**
     * Дає кожному фото повний ліміт часу PHP: два десятки великих фото разом могли б його вичерпати, а фатальна зупинка
     * не виконує afterRollBack, і файли лишилися б без записів. У консолі ліміту немає (0), його не вмикаємо.
     */
    private function restartTimeLimit(): void
    {
        $limit = (int) ini_get('max_execution_time');

        // Хостинг може вимкнути функцію (disable_functions): тоді діє звичайний ліміт на весь запит
        if ($limit > 0 && function_exists('set_time_limit')) {
            set_time_limit($limit);
        }
    }

    /**
     * Прибирає з оригіналу метадані (сайт віддає сам файл, а в них бувають координати зйомки), створює поряд з ним
     * зменшені WebP-копії ({ім'я}-thumb.webp і {ім'я}-thumb-small.webp) і повертає атрибути для запису зображення: вагу
     * й розміри оригіналу (з урахуванням EXIF-орієнтації), URL і фактичні ширини копій (для srcset на сайті).
     *
     * @return array{size: int, width: int, height: int, thumb_url: string, thumb_small_url: string, thumb_width: int, thumb_small_width: int}
     */
    private function storeThumb(string $path): array
    {
        $disk = Storage::disk('public');

        $image = ImageManager::usingDriver(Driver::class)->decodePath($disk->path($path));
        $width = $image->width();
        $height = $image->height();

        [$thumbPath, $thumbSmallPath] = $this->thumbPaths($path);

        // До перезапису оригіналу: у новому файлі профілю вже не було б
        $colorProfile = ColorProfile::extract((string) $disk->get($path));

        if ($this->hasMetadata($path)) {
            $this->replaceOriginal($path, $image, $colorProfile);
        }

        // scaleDown змінює зображення на місці, тож мала копія робиться з уже зменшеної, а не з оригіналу
        $image->scaleDown(self::THUMB_MAX_SIDE, self::THUMB_MAX_SIDE);
        $thumbWidth = $image->width();
        $this->writeFile($thumbPath, $this->encode($image, Format::WEBP, self::THUMB_QUALITY, $colorProfile));

        $image->scaleDown(width: self::THUMB_SMALL_MAX_WIDTH);
        $thumbSmallWidth = $image->width();
        $this->writeFile($thumbSmallPath, $this->encode($image, Format::WEBP, self::THUMB_QUALITY, $colorProfile));

        return [
            'size' => $disk->size($path),
            'width' => $width,
            'height' => $height,
            'thumb_url' => $disk->url($thumbPath),
            'thumb_small_url' => $disk->url($thumbSmallPath),
            'thumb_width' => $thumbWidth,
            'thumb_small_width' => $thumbSmallWidth,
        ];
    }

    private function hasMetadata(string $path): bool
    {
        return Str::contains((string) Storage::disk('public')->get($path), self::METADATA_MARKERS);
    }

    /**
     * Перезаписує оригінал уже розпакованим зображенням: GD не переносить метаданих, а поворот за EXIF застосовано під
     * час декодування. Спершу пишеться тимчасовий файл, тож збій запису не зіпсує єдиний оригінал.
     */
    private function replaceOriginal(string $path, ImageInterface $image, ?string $colorProfile): void
    {
        // Поворот фото з телефона лежить у метаданих. Без exif він лишився б незастосованим, а після перезапису —
        // втраченим назавжди. Composer перевіряє розширення лише в консолі, а сайт може мати інші налаштування PHP
        if (! function_exists('exif_read_data')) {
            throw new RuntimeException('Потрібне розширення PHP exif: без нього фото з телефона втратять поворот');
        }

        $disk = Storage::disk('public');
        $temporaryPath = "{$path}.tmp";
        $format = Format::create(pathinfo($path, PATHINFO_EXTENSION));

        try {
            $this->writeFile($temporaryPath, $this->encode($image, $format, self::ORIGINAL_QUALITY, $colorProfile));

            if (! $disk->move($temporaryPath, $path)) {
                throw new RuntimeException("Не вдалося замінити файл {$path}");
            }
        } catch (Throwable $exception) {
            $disk->delete($temporaryPath);

            throw $exception;
        }
    }

    /**
     * Вміст файлу в заданому форматі з колірним профілем оригіналу, якщо він був.
     */
    private function encode(ImageInterface $image, Format $format, int $quality, ?string $colorProfile): string
    {
        // PNG стискається без втрат і якості не має
        $options = $format === Format::PNG ? [] : ['quality' => $quality];
        $contents = $image->encodeUsingFormat($format, ...$options)->toString();

        return $colorProfile === null ? $contents : ColorProfile::embed($contents, $colorProfile);
    }

    /**
     * Диск не кидає винятків (throw => false), а запис зображення не має посилатися на файл, якого немає.
     */
    private function writeFile(string $path, string $contents): void
    {
        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException("Не вдалося записати файл {$path}");
        }
    }

    /**
     * Ширини копій, які вже лежать на диску, а в записі бракує лише їх (зображення оброблено до того, як ширини почали
     * зберігатися): читаються із заголовка файлу без декодування й нового кодування. null — копій чи розмірів
     * оригіналу немає, тож потрібна повна обробка.
     *
     * @return array{thumb_width: int, thumb_small_width: int}|null
     */
    private function existingThumbWidths(Image $image, string $path): ?array
    {
        [$thumbPath, $thumbSmallPath] = $this->thumbPaths($path);
        $disk = Storage::disk('public');

        if ($image->width === null || $image->height === null
            || $image->thumb_url !== $disk->url($thumbPath) || $image->thumb_small_url !== $disk->url($thumbSmallPath)
            || ! $disk->exists($thumbPath) || ! $disk->exists($thumbSmallPath)) {
            return null;
        }

        $thumbSize = @getimagesize($disk->path($thumbPath));
        $thumbSmallSize = @getimagesize($disk->path($thumbSmallPath));

        if ($thumbSize === false || $thumbSmallSize === false) {
            return null;
        }

        return ['thumb_width' => $thumbSize[0], 'thumb_small_width' => $thumbSmallSize[0]];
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
     */
    public function deleteUnused(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        foreach ($this->imageRepository->orphanedAmong($ids) as $image) {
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
