<?php

namespace Tests\Feature\Services;

use App\Data\ImageData;
use App\Models\Image;
use App\Models\News;
use App\Models\PhotoGallery;
use App\Services\Image\ColorProfile;
use App\Services\Image\ImageService;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class ImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private ImageServiceInterface $imageService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->imageService = app(ImageServiceInterface::class);
    }

    public function test_it_processes_and_stores_uploaded_images_correctly(): void
    {
        Storage::fake('public');

        $gallery = PhotoGallery::factory()->create([
            'title' => 'Тестова Галерея',
        ]);

        $file1 = UploadedFile::fake()->image('avatar.jpg');
        $file2 = UploadedFile::fake()->image('banner.png');

        $this->imageService->syncImages($gallery, [], [$file1, $file2]);

        $this->assertDatabaseCount('images', 2);

        $images = Image::all();
        foreach ($images as $image) {
            $relativeStoragePath = str_replace('/storage/', '', $image->url);
            Storage::disk('public')->assertExists($relativeStoragePath);

            $this->assertEquals('Тестова Галерея', $image->alt);
        }

        $this->assertCount(2, $gallery->fresh()->images);
    }

    public function test_it_syncs_existing_images_and_drops_unprovided_ones(): void
    {
        Storage::fake('public');

        $gallery = PhotoGallery::factory()->create();

        $image1 = Image::factory()->create();
        $image2 = Image::factory()->create();
        $image3 = Image::factory()->create();

        $gallery->images()->attach([$image1->id, $image2->id, $image3->id]);
        $this->assertCount(3, $gallery->fresh()->images);

        $this->imageService->syncImages($gallery, [$image1->id, $image2->id], [], [$image1->id, $image2->id, $image3->id]);

        $gallery->refresh();
        $this->assertCount(2, $gallery->images);
        $this->assertTrue($gallery->images->contains($image1));
        $this->assertTrue($gallery->images->contains($image2));
        $this->assertFalse($gallery->images->contains($image3));
    }

    public function test_it_combines_existing_and_newly_uploaded_images(): void
    {
        Storage::fake('public');

        $gallery = PhotoGallery::factory()->create();
        $existingImage = Image::factory()->create();
        $gallery->images()->attach($existingImage->id);

        $newFile = UploadedFile::fake()->image('new_photo.jpg');

        $this->imageService->syncImages($gallery, [$existingImage->id], [$newFile]);

        $gallery->refresh();
        $this->assertCount(2, $gallery->images);
        $this->assertTrue($gallery->images->contains($existingImage));
    }

    public function test_it_stores_uploads_in_folder_named_by_uuid_not_id(): void
    {
        Storage::fake('public');

        $gallery = PhotoGallery::factory()->create();

        $this->imageService->syncImages($gallery, [], [UploadedFile::fake()->image('photo.jpg')]);

        $image = Image::query()->firstOrFail();

        $this->assertStringContainsString("uploads/photo_galleries/{$gallery->uuid}/", $image->url);
        $this->assertStringNotContainsString("uploads/photo_galleries/{$gallery->id}/", $image->url);
    }

    public function test_image_urls_are_relative_and_do_not_depend_on_default_disk(): void
    {
        config(['filesystems.default' => 's3', 'app.url' => 'https://school.example']);
        Storage::fake('public');

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('event.jpg')]);

        $image = $news->fresh()->images->sole();

        foreach ([$image->url, $image->thumb_url, $image->thumb_small_url] as $url) {
            $this->assertStringStartsWith("/storage/uploads/news/{$news->uuid}/", $url);
        }

        $this->assertSame('/storage', config('filesystems.disks.public.url'));
    }

    public function test_it_attaches_uploads_to_news_in_news_folder(): void
    {
        Storage::fake('public');

        $news = News::factory()->create(['title' => 'Свято школи']);

        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('event.jpg')]);

        $image = $news->fresh()->images->sole();
        $this->assertStringContainsString("uploads/news/{$news->uuid}/", $image->url);
        $this->assertSame('Свято школи', $image->alt);
    }

    public function test_random_images_are_data_objects(): void
    {
        News::factory()->create(['publish' => true])->images()->attach(Image::factory()->count(12)->create());

        $images = $this->imageService->getRandomImages();

        $this->assertInstanceOf(Collection::class, $images);
        $this->assertCount(10, $images);
        $this->assertContainsOnlyInstancesOf(ImageData::class, $images);
    }

    public function test_image_service_is_bound_as_singleton(): void
    {
        $this->assertInstanceOf(ImageService::class, $this->imageService);
        $this->assertSame($this->imageService, app(ImageServiceInterface::class));
    }

    public function test_uploaded_image_extension_comes_from_its_content_not_from_client_name(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();

        // Справжній PNG: фейк UploadedFile::fake()->image() визначав би тип за іменем x.html.
        $path = tempnam(sys_get_temp_dir(), 'image-');
        imagepng(imagecreatetruecolor(4, 4), $path);
        file_put_contents($path, '<script>alert(document.domain)</script>', FILE_APPEND);

        $this->imageService->syncImages($news, [], [new UploadedFile($path, 'x.html', null, null, true)]);

        $image = $news->fresh()->images->sole();

        $this->assertStringEndsWith('.png', $image->url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $image->url));
    }

    public function test_detached_image_used_nowhere_else_is_deleted_with_its_file(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
        [$kept, $removed] = $news->fresh()->images->sortBy('id')->values()->all();

        $this->imageService->syncImages($news, [$kept->id], [], [$kept->id, $removed->id]);

        $this->assertModelMissing($removed);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $removed->url));
        $this->assertModelExists($kept);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $kept->url));
    }

    public function test_detached_image_still_used_by_another_owner_or_deleted_owner_is_kept(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [
            UploadedFile::fake()->image('shared.jpg'),
            UploadedFile::fake()->image('trashed-owner.jpg'),
        ]);
        [$shared, $ofTrashed] = $news->fresh()->images->sortBy('id')->values()->all();

        PhotoGallery::factory()->create()->images()->attach($shared->id);
        $trashedNews = News::factory()->create();
        $trashedNews->images()->attach($ofTrashed->id);
        $trashedNews->delete();

        $this->imageService->syncImages($news, [], [], [$shared->id, $ofTrashed->id]);

        $this->assertModelExists($shared);
        $this->assertModelExists($ofTrashed);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $shared->url));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $ofTrashed->url));
    }

    public function test_upload_stores_original_dimensions_and_scaled_down_webp_thumb(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();

        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('wide.jpg', 2000, 1000)]);

        $image = $news->fresh()->images->sole();
        $this->assertSame(2000, $image->width);
        $this->assertSame(1000, $image->height);
        $this->assertStringEndsWith('-thumb.webp', $image->thumb_url);

        $thumb = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_url));
        [$thumbWidth, $thumbHeight, $thumbType] = getimagesize($thumb);
        $this->assertSame([1024, 512, IMAGETYPE_WEBP], [$thumbWidth, $thumbHeight, $thumbType]);

        $this->assertStringEndsWith('-thumb-small.webp', $image->thumb_small_url);
        $small = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_small_url));
        [$smallWidth, $smallHeight, $smallType] = getimagesize($small);
        $this->assertSame([720, 360, IMAGETYPE_WEBP], [$smallWidth, $smallHeight, $smallType]);

        // Ширини копій для srcset — фактичні, від бекенду
        $this->assertSame([1024, 720], [$image->thumb_width, $image->thumb_small_width]);
    }

    public function test_small_thumb_is_limited_by_width_so_portrait_photos_stay_sharp_in_cards(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();

        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('portrait.jpg', 960, 1280)]);

        $image = $news->fresh()->images->sole();
        $thumb = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_url));
        $small = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_small_url));

        $this->assertSame([768, 1024], array_slice(getimagesize($thumb), 0, 2));
        $this->assertSame([720, 960], array_slice(getimagesize($small), 0, 2));
        $this->assertSame([768, 720], [$image->thumb_width, $image->thumb_small_width]);
    }

    public function test_thumb_of_small_image_is_not_upscaled(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();

        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('small.png', 300, 200)]);

        $image = $news->fresh()->images->sole();
        $thumb = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_url));

        $this->assertSame([300, 200], array_slice(getimagesize($thumb), 0, 2));

        $small = Storage::disk('public')->path(str_replace('/storage/', '', $image->thumb_small_url));
        $this->assertSame([300, 200], array_slice(getimagesize($small), 0, 2));
    }

    public function test_detached_image_is_deleted_with_its_thumb(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('a.jpg')]);
        $image = $news->fresh()->images->sole();

        $this->imageService->syncImages($news, [], [], [$image->id]);

        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $image->url));
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $image->thumb_url));
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $image->thumb_small_url));
    }

    public function test_optimize_creates_thumbs_only_for_stored_uploads_without_one(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg', 1600, 1200)->getContent());
        $legacy = Image::factory()->create([
            'url' => '/storage/uploads/news/legacy/photo.jpg',
            'disk' => 'public',
            'thumb_url' => null,
            'width' => null,
            'height' => null,
        ]);
        $missingFile = Image::factory()->create(['url' => '/storage/uploads/news/legacy/gone.jpg', 'disk' => 'public', 'thumb_url' => null]);
        $external = Image::factory()->create(['disk' => 's3', 'thumb_url' => null]);

        $this->assertSame(1, $this->imageService->optimizeStoredImages());

        $legacy->refresh();
        $this->assertSame([1600, 1200], [$legacy->width, $legacy->height]);
        $this->assertSame('/storage/uploads/news/legacy/photo-thumb.webp', $legacy->thumb_url);
        Storage::disk('public')->assertExists('uploads/news/legacy/photo-thumb.webp');
        $this->assertNull($missingFile->fresh()->thumb_url);
        $this->assertNull($external->fresh()->thumb_url);

        // Повторний запуск нічого не переробляє
        $this->assertSame(0, $this->imageService->optimizeStoredImages());
    }

    public function test_optimize_adds_small_thumb_to_images_that_only_have_the_large_one(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg', 1600, 1200)->getContent());
        $image = Image::factory()->create([
            'url' => '/storage/uploads/news/legacy/photo.jpg',
            'disk' => 'public',
            'thumb_url' => '/storage/uploads/news/legacy/photo-thumb.webp',
            'thumb_small_url' => null,
        ]);

        $this->assertSame(1, $this->imageService->optimizeStoredImages());

        $this->assertSame('/storage/uploads/news/legacy/photo-thumb-small.webp', $image->fresh()->thumb_small_url);
        Storage::disk('public')->assertExists('uploads/news/legacy/photo-thumb-small.webp');
        $this->assertSame(0, $this->imageService->optimizeStoredImages());
    }

    public function test_optimize_adds_thumb_widths_to_images_processed_before_widths_were_stored(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg', 1600, 1200)->getContent());
        $image = Image::factory()->create([
            'url' => '/storage/uploads/news/legacy/photo.jpg',
            'disk' => 'public',
            'thumb_url' => '/storage/uploads/news/legacy/photo-thumb.webp',
            'thumb_small_url' => '/storage/uploads/news/legacy/photo-thumb-small.webp',
            'thumb_width' => null,
            'thumb_small_width' => null,
        ]);

        $this->assertSame(1, $this->imageService->optimizeStoredImages());

        $image->refresh();
        $this->assertSame([1024, 720], [$image->thumb_width, $image->thumb_small_width]);
        $this->assertSame(0, $this->imageService->optimizeStoredImages());
    }

    public function test_optimize_reads_widths_of_existing_thumbs_without_encoding_them_again(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg', 1600, 1200)->getContent());
        // Розміри копій навмисно інші, ніж дала б обробка (1024 і 720): так видно, що ширини прочитано з файлів
        $disk->put('uploads/news/legacy/photo-thumb.webp', UploadedFile::fake()->image('t.png', 900, 675)->getContent());
        $disk->put('uploads/news/legacy/photo-thumb-small.webp', UploadedFile::fake()->image('s.png', 500, 375)->getContent());
        $thumbBefore = $disk->get('uploads/news/legacy/photo-thumb.webp');

        $image = Image::factory()->create([
            'url' => '/storage/uploads/news/legacy/photo.jpg',
            'disk' => 'public',
            'width' => 1600,
            'height' => 1200,
            'thumb_url' => '/storage/uploads/news/legacy/photo-thumb.webp',
            'thumb_small_url' => '/storage/uploads/news/legacy/photo-thumb-small.webp',
            'thumb_width' => null,
            'thumb_small_width' => null,
        ]);

        $this->assertSame(1, $this->imageService->optimizeStoredImages());

        $image->refresh();
        $this->assertSame([900, 500], [$image->thumb_width, $image->thumb_small_width]);
        $this->assertSame($thumbBefore, $disk->get('uploads/news/legacy/photo-thumb.webp'));
        $this->assertSame(0, $this->imageService->optimizeStoredImages());
    }

    public function test_optimize_reports_broken_image_and_processes_the_rest(): void
    {
        Storage::fake('public');
        Exceptions::fake();

        Storage::disk('public')->put('uploads/news/legacy/broken.jpg', 'not an image');
        $broken = Image::factory()->create(['url' => '/storage/uploads/news/legacy/broken.jpg', 'disk' => 'public', 'thumb_url' => null]);
        Storage::disk('public')->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg')->getContent());
        $valid = Image::factory()->create(['url' => '/storage/uploads/news/legacy/photo.jpg', 'disk' => 'public', 'thumb_url' => null]);

        $this->assertSame(1, $this->imageService->optimizeStoredImages());

        Exceptions::assertReportedCount(1);
        $this->assertNull($broken->fresh()->thumb_url);
        $this->assertNotNull($broken->fresh()->thumbs_failed_at);
        $this->assertSame('/storage/uploads/news/legacy/photo-thumb.webp', $valid->fresh()->thumb_url);
    }

    public function test_optimize_skips_image_that_already_failed_until_retry_is_requested(): void
    {
        Storage::fake('public');
        Exceptions::fake();

        Storage::disk('public')->put('uploads/news/legacy/broken.jpg', 'not an image');
        $broken = Image::factory()->create(['url' => '/storage/uploads/news/legacy/broken.jpg', 'disk' => 'public', 'thumb_url' => null]);

        $this->imageService->optimizeStoredImages();

        // Наступний деплой не обробляє й не звітує його знову
        $this->assertSame(0, $this->imageService->optimizeStoredImages());
        Exceptions::assertReportedCount(1);

        // Файл замінили справним: --retry-failed обробляє його й знімає позначку
        Storage::disk('public')->put('uploads/news/legacy/broken.jpg', UploadedFile::fake()->image('broken.jpg')->getContent());

        $this->artisan('images:optimize', ['--retry-failed' => true])
            ->expectsOutput('Оброблено зображень: 1')
            ->assertSuccessful();

        $this->assertSame('/storage/uploads/news/legacy/broken-thumb.webp', $broken->fresh()->thumb_url);
        $this->assertNull($broken->fresh()->thumbs_failed_at);
    }

    public function test_failed_upload_removes_files_it_already_stored(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();

        $failed = false;

        try {
            // Другий файл не зображення: GD не декодує його вже після збереження першого зображення з копіями
            $this->imageService->syncImages($news, [], [
                UploadedFile::fake()->image('ok.jpg'),
                UploadedFile::fake()->createWithContent('broken.jpg', 'not an image'),
            ]);
        } catch (Throwable) {
            $failed = true;
        }

        $this->assertTrue($failed);
        $this->assertSame([], Storage::disk('public')->allFiles());
        // Запис першого зображення відкочено разом з його файлами
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $news->images()->pluck('images.id')->all());
    }

    public function test_optimize_command_reports_processed_images(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('uploads/news/legacy/photo.jpg', UploadedFile::fake()->image('photo.jpg')->getContent());
        Image::factory()->create(['url' => '/storage/uploads/news/legacy/photo.jpg', 'disk' => 'public', 'thumb_url' => null]);

        $this->artisan('images:optimize')
            ->expectsOutput('Оброблено зображень: 1')
            ->assertSuccessful();
    }

    public function test_uploaded_files_are_removed_when_callers_transaction_fails_after_sync(): void
    {
        Storage::fake('public');
        $news = News::factory()->create();

        try {
            DB::transaction(function () use ($news): void {
                $this->imageService->syncImages($news, [], [UploadedFile::fake()->image('ok.jpg')]);
                $this->assertCount(3, Storage::disk('public')->allFiles());

                throw new RuntimeException('Збій після збереження зображень');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('images', 0);
    }

    /**
     * JPEG 200 × 100 з EXIF: координати зйомки (GPS) і поворот на 90° (Orientation 6), як у фото з телефона.
     */
    private function photoWithGps(): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(200, 100));
        $jpeg = ob_get_clean();

        $tiff = "II*\0".pack('V', 8)
            .pack('v', 2).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('vvVV', 0x8825, 4, 1, 38).pack('V', 0)
            .pack('v', 2).pack('vvV', 1, 2, 2)."N\0\0\0".pack('vvVV', 2, 5, 3, 68).pack('V', 0)
            .pack('V*', 48, 1, 26, 1, 57, 1);
        $exif = "Exif\0\0".$tiff;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }

    public function test_upload_stores_original_without_gps_and_already_rotated(): void
    {
        Storage::fake('public');
        $photo = $this->photoWithGps();
        $this->assertStringContainsString("Exif\0\0", $photo);

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [UploadedFile::fake()->createWithContent('phone.jpg', $photo)]);

        $image = $news->fresh()->images->sole();
        $path = str_replace('/storage/', '', $image->url);
        $stored = Storage::disk('public')->get($path);

        $this->assertStringNotContainsString("Exif\0\0", $stored);
        // Без EXIF браузер не повертає фото сам, тож повернутим має бути сам файл
        $this->assertSame([100, 200, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($stored), 0, 3));
        $this->assertSame([100, 200], [$image->width, $image->height]);
        $this->assertSame(strlen($stored), (int) $image->size);
        $this->assertCount(3, Storage::disk('public')->allFiles());
    }

    public function test_original_without_metadata_is_stored_unchanged(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('clean.jpg', 300, 200);
        $contents = $file->getContent();

        $news = News::factory()->create();
        $this->imageService->syncImages($news, [], [$file]);

        $path = str_replace('/storage/', '', $news->fresh()->images->sole()->url);
        $this->assertSame($contents, Storage::disk('public')->get($path));
    }

    public function test_strip_metadata_command_cleans_only_photos_that_have_it(): void
    {
        Storage::fake('public');
        Exceptions::fake();
        $disk = Storage::disk('public');

        $clean = UploadedFile::fake()->image('clean.jpg')->getContent();
        $disk->put('uploads/news/old/gps.jpg', $this->photoWithGps());
        $disk->put('uploads/news/old/clean.jpg', $clean);
        $disk->put('uploads/news/old/broken.jpg', "Exif\0\0 not an image");
        foreach (['broken', 'gps', 'clean'] as $name) {
            Image::factory()->create(['url' => "/storage/uploads/news/old/{$name}.jpg", 'disk' => 'public']);
        }

        $this->artisan('images:strip-metadata')->expectsOutput('Очищено зображень: 1')->assertSuccessful();

        Exceptions::assertReportedCount(1);
        $this->assertStringNotContainsString("Exif\0\0", $disk->get('uploads/news/old/gps.jpg'));
        $this->assertSame($clean, $disk->get('uploads/news/old/clean.jpg'));
        $this->assertSame("Exif\0\0 not an image", $disk->get('uploads/news/old/broken.jpg'));
    }

    public function test_optimize_does_not_store_urls_of_thumbs_it_failed_to_write(): void
    {
        Storage::fake('public');
        Exceptions::fake();

        $disk = Storage::disk('public');
        $disk->put('uploads/news/old/photo.jpg', UploadedFile::fake()->image('photo.jpg')->getContent());
        // На місці копії лежить тека, тож записати файл не вийде
        $disk->makeDirectory('uploads/news/old/photo-thumb.webp');
        $image = Image::factory()->create(['url' => '/storage/uploads/news/old/photo.jpg', 'disk' => 'public', 'thumb_url' => null]);

        $this->assertSame(0, $this->imageService->optimizeStoredImages());

        Exceptions::assertReportedCount(1);
        $this->assertNull($image->fresh()->thumb_url);
        $this->assertNotNull($image->fresh()->thumbs_failed_at);
    }

    /**
     * Мінімальний колірний профіль: заголовок на 128 байтів, де з 16-го — простір кольорів.
     */
    private function colorProfile(string $colorSpace = 'RGB '): string
    {
        return str_pad(str_repeat("\0", 16).$colorSpace, 131, 'x');
    }

    public function test_color_profile_of_phone_photo_is_kept_in_original_and_thumbs(): void
    {
        Storage::fake('public');

        $photo = ColorProfile::embed($this->photoWithGps(), $this->colorProfile());
        $news = News::factory()->create();

        $this->imageService->syncImages($news, [], [UploadedFile::fake()->createWithContent('phone.jpg', $photo)]);

        $image = $news->fresh()->images->sole();

        foreach ([$image->url, $image->thumb_url, $image->thumb_small_url] as $url) {
            $stored = Storage::disk('public')->get(str_replace('/storage/', '', $url));

            $this->assertSame($this->colorProfile(), ColorProfile::extract($stored), $url);
            $this->assertStringNotContainsString("Exif\0\0", $stored);
            $this->assertNotFalse(imagecreatefromstring($stored));
        }
    }

    public function test_color_profile_is_embedded_and_read_back_in_every_format(): void
    {
        // Довший за один сегмент JPEG (65519 байтів), непарної довжини
        $profile = $this->colorProfile().random_bytes(70000);

        $image = imagecreatetruecolor(7, 5);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 200, 10, 10, 64));

        $encoders = [
            'jpeg' => fn () => imagejpeg($image),
            'png' => fn () => imagepng($image),
            'webp' => fn () => imagewebp($image, null, 78),
            'webp lossless' => fn () => imagewebp($image, null, IMG_WEBP_LOSSLESS),
        ];

        foreach ($encoders as $format => $encode) {
            ob_start();
            $encode();
            $plain = ob_get_clean();

            $this->assertNull(ColorProfile::extract($plain), $format);

            $embedded = ColorProfile::embed($plain, $profile);

            $this->assertSame($profile, ColorProfile::extract($embedded), $format);
            $this->assertSame([7, 5], array_slice(getimagesizefromstring($embedded), 0, 2), $format);

            $decoded = imagecreatefromstring($embedded);
            $this->assertSame(
                imagecolorat(imagecreatefromstring($plain), 3, 2),
                imagecolorat($decoded, 3, 2),
                $format,
            );
        }
    }

    public function test_png_color_profile_that_unpacks_into_too_much_memory_is_ignored(): void
    {
        ob_start();
        imagepng(imagecreatetruecolor(2, 2));
        $png = ob_get_clean();

        // Нулі стискаються до кількох кілобайтів, а розпаковуються в 5 МБ
        $image = ColorProfile::embed($png, $this->colorProfile().str_repeat("\0", 5 * 1024 * 1024));

        $this->assertLessThan(20 * 1024, strlen($image));
        $this->assertNull(ColorProfile::extract($image));
    }

    public function test_color_profile_of_other_color_space_is_ignored(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(2, 2));
        $jpeg = ob_get_clean();

        // GD перетворює CMYK на RGB, тож такий профіль до результату вже не підходить
        $this->assertNull(ColorProfile::extract(ColorProfile::embed($jpeg, $this->colorProfile('CMYK'))));
        $this->assertNull(ColorProfile::extract('not an image'));
    }
}
