<?php

namespace Tests\Feature\Admin;

use App\Data\ImageData;
use App\Models\Image;
use App\Models\News;
use App\Models\PhotoGallery;
use App\Services\Image\ImageService;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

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

        $this->imageService->syncImages($gallery, [$image1->id, $image2->id], []);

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
        Image::factory()->count(12)->create();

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

        $this->imageService->syncImages($news, [$kept->id], []);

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

        $this->imageService->syncImages($news, [], []);

        $this->assertModelExists($shared);
        $this->assertModelExists($ofTrashed);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $shared->url));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $ofTrashed->url));
    }
}
