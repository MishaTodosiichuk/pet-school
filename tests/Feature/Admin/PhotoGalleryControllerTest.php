<?php

namespace Tests\Feature\Admin;

use App\Data\PhotoGalleryData;
use App\Enums\FormAction;
use App\Models\Image;
use App\Models\PhotoGallery;
use App\Models\User;
use App\Services\Image\ImageServiceInterface;
use App\Services\PhotoGallery\PhotoGalleryService;
use App\Services\PhotoGallery\PhotoGalleryServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PhotoGalleryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_index_page_is_displayed(): void
    {
        PhotoGallery::factory()->create([
            'title' => 'Головне меню',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.gallery.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.gallery.index');
        $response->assertViewHas(['gallery', 'tableConfig', 'breadcrumbs']);
    }

    public function test_create_page_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.gallery.create'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.gallery.create');
        $response->assertViewHas(['breadcrumbs', 'formConfig']);
    }

    public function test_edit_page_is_displayed(): void
    {
        $gallery = PhotoGallery::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.gallery.edit', $gallery->id));

        $response->assertOk();
        $response->assertViewIs('admin.pages.gallery.edit');
        $response->assertViewHas(['gallery', 'breadcrumbs', 'formConfig']);
    }

    public function test_gallery_can_be_created(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => 'Home Slider',
            'key' => 'home_slider',
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseHas('photo_galleries', [
            'title' => 'Home Slider',
            'key' => 'home_slider',
        ]);
    }

    public function test_gallery_can_be_updated(): void
    {
        $gallery = PhotoGallery::factory()->create([
            'title' => 'Old Gallery',
            'key' => 'old_key',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery->id), [
            'title' => 'New Gallery',
            'key' => 'new_key',
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseHas('photo_galleries', [
            'id' => $gallery->id,
            'title' => 'New Gallery',
            'key' => 'new_key',
        ]);
    }

    public function test_gallery_can_be_deleted(): void
    {
        $gallery = PhotoGallery::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $gallery));

        $response->assertRedirect(route('admin.gallery.index'));

        $this->assertSoftDeleted('photo_galleries', [
            'id' => $gallery->id,
        ]);
    }

    public function test_gallery_can_be_created_with_images(): void
    {
        Storage::fake('public');

        $files = [
            UploadedFile::fake()->image('photo1.jpg'),
            UploadedFile::fake()->image('photo2.jpg'),
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => 'Gallery with images',
            'key' => 'event_gallery',
            'images_uploads' => $files,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.gallery.index'));

        $gallery = PhotoGallery::query()->where('key', 'event_gallery')->first();
        $this->assertNotNull($gallery);
        $this->assertCount(2, $gallery->images()->get());

        $image = Image::query()->first();
        $this->assertDatabaseHas('photo_galleries_image', [
            'photo_gallery_id' => $gallery->id,
            'image_id' => $image->id,
        ]);

        Storage::disk('public')->assertExists(str_replace('/storage/', '', $image->url));
    }

    public function test_index_lists_galleries_as_data_objects(): void
    {
        PhotoGallery::factory()->create();

        $gallery = $this->actingAs($this->admin)->get(route('admin.gallery.index'))->viewData('gallery');

        $this->assertInstanceOf(PhotoGalleryData::class, $gallery->first());
    }

    public function test_photo_gallery_service_is_bound_as_singleton(): void
    {
        $service = app(PhotoGalleryServiceInterface::class);

        $this->assertInstanceOf(PhotoGalleryService::class, $service);
        $this->assertSame($service, app(PhotoGalleryServiceInterface::class));
    }

    public function test_create_form_has_publish_off_and_empty_gallery(): void
    {
        $fields = $this->actingAs($this->admin)->get(route('admin.gallery.create'))->viewData('formConfig')['fields'];

        $this->assertNull($fields['publish']['value']);
        $this->assertSame([], $fields['images']['value']);
        $this->assertArrayNotHasKey('images', $fields['images']);
    }

    public function test_edit_form_shows_images_in_sort_order(): void
    {
        $gallery = PhotoGallery::factory()->create();
        $first = Image::factory()->create(['url' => '/storage/a.jpg', 'alt' => 'Перше']);
        $second = Image::factory()->create(['url' => '/storage/b.jpg', 'alt' => 'Друге']);
        $gallery->images()->attach([$second->id => ['sort_order' => 1], $first->id => ['sort_order' => 0]]);

        $field = $this->actingAs($this->admin)->get(route('admin.gallery.edit', $gallery))->viewData('formConfig')['fields']['images'];

        $this->assertSame([$first->id, $second->id], $field['value']);
        $this->assertSame([
            ['id' => $first->id, 'url' => '/storage/a.jpg', 'alt' => 'Перше'],
            ['id' => $second->id, 'url' => '/storage/b.jpg', 'alt' => 'Друге'],
        ], $field['images']);
    }

    public function test_existing_images_can_be_attached_and_sorted_in_gallery(): void
    {
        $image1 = Image::factory()->create();
        $image2 = Image::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => 'Sorted Gallery',
            'key' => 'sorted_gallery',
            'images' => [$image2->id, $image1->id],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $gallery = PhotoGallery::query()->where('key', 'sorted_gallery')->first();

        $this->assertDatabaseHas('photo_galleries_image', [
            'photo_gallery_id' => $gallery->id,
            'image_id' => $image2->id,
        ]);

        $images = $gallery->fresh()->images()->get();
        $this->assertEquals($image2->id, $images->first()->id);
    }

    public function test_images_can_be_reordered_and_detached_on_update(): void
    {
        Storage::fake('public');

        $gallery = PhotoGallery::factory()->create([
            'title' => 'Галерея',
        ]);

        $image1 = Image::factory()->create();
        $image2 = Image::factory()->create();

        $gallery->images()->attach([$image1->id, $image2->id]);

        $newFile = UploadedFile::fake()->image('new_photo.jpg');

        $response = $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery->id), [
            'title' => 'Updated Gallery',
            'key' => $gallery->key,
            'loaded_images' => "{$image1->id},{$image2->id}",
            'images' => [$image2->id],
            'images_uploads' => [$newFile],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseHas('photo_galleries_image', [
            'photo_gallery_id' => $gallery->id,
            'image_id' => $image2->id,
        ]);

        $this->assertDatabaseMissing('photo_galleries_image', [
            'photo_gallery_id' => $gallery->id,
            'image_id' => $image1->id,
        ]);

        $newImageInDb = Image::query()->where('alt', 'Updated Gallery')->first();
        $this->assertNotNull($newImageInDb);

        $this->assertDatabaseHas('photo_galleries_image', [
            'photo_gallery_id' => $gallery->id,
            'image_id' => $newImageInDb->id,
        ]);

        $this->assertCount(2, $gallery->fresh()->images);
    }

    public function test_index_can_search_galleries(): void
    {
        PhotoGallery::factory()->create(['title' => 'Summer Party']);
        PhotoGallery::factory()->create(['title' => 'Winter Meetup']);

        $response = $this->actingAs($this->admin)->get(route('admin.gallery.index', [
            'query' => 'Summer',
        ]));

        $response->assertOk();
        $galleries = $response->viewData('gallery');
        $this->assertCount(1, $galleries);
        $this->assertSame('Summer Party', $galleries->first()->title);
    }

    public function test_scopes_filter_galleries_correctly(): void
    {
        $published = PhotoGallery::factory()->create(['key' => 'first_key', 'publish' => true]);
        $draft = PhotoGallery::factory()->create(['key' => 'second_key', 'publish' => false]);

        $publishedGalleries = PhotoGallery::published()->get();
        $this->assertCount(1, $publishedGalleries);
        $this->assertTrue($publishedGalleries->contains($published));
        $this->assertFalse($publishedGalleries->contains($draft));

        $foundByKey = PhotoGallery::byKey('second_key')->first();
        $this->assertNotNull($foundByKey);
        $this->assertEquals($draft->id, $foundByKey->id);
    }

    public function test_gallery_is_not_changed_when_its_images_fail_to_process(): void
    {
        $gallery = PhotoGallery::factory()->create(['title' => 'Old Gallery']);

        $this->mock(ImageServiceInterface::class)
            ->shouldReceive('syncImages')
            ->andThrow(new RuntimeException('GD failed'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery->id), [
                'title' => 'New Gallery',
                'key' => $gallery->key,
                'redirect_after' => 'save',
            ]);
            $this->fail('Очікувався виняток обробки зображення');
        } catch (RuntimeException $exception) {
            $this->assertSame('GD failed', $exception->getMessage());
        }

        $this->assertSame('Old Gallery', $gallery->fresh()->title);
    }

    public function test_gallery_store_validation_fails_without_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => '',
            'key' => '',
        ]);

        $response->assertSessionHasErrors(['title', 'key']);
        $this->assertDatabaseCount('photo_galleries', 0);
    }

    public function test_gallery_key_must_be_unique(): void
    {
        PhotoGallery::factory()->create(['key' => 'unique_key']);

        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => 'Duplicate Gallery',
            'key' => 'unique_key',
        ]);

        $response->assertSessionHasErrors(['key']);
        $this->assertDatabaseCount('photo_galleries', 1);
    }

    public function test_guest_cannot_access_gallery_admin_routes(): void
    {
        $gallery = PhotoGallery::factory()->create();

        $this->get(route('admin.gallery.index'))->assertRedirect('/login');
        $this->get(route('admin.gallery.edit', $gallery->id))->assertRedirect('/login');
        $this->post(route('admin.gallery.store'), [])->assertRedirect('/login');
        $this->delete(route('admin.gallery.destroy', $gallery->id))->assertRedirect('/login');
    }

    public function test_gallery_keeps_images_in_submitted_order(): void
    {
        $gallery = PhotoGallery::factory()->create();
        [$a, $b, $c] = Image::factory()->count(3)->create()->all();
        $gallery->images()->attach([$a->id, $b->id, $c->id]);

        $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery), [
            'title' => $gallery->title,
            'key' => $gallery->key,
            'images' => [$c->id, $a->id, $b->id],
            'redirect_after' => FormAction::Save->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame([$c->id, $a->id, $b->id], $gallery->fresh()->images->pluck('id')->all());
        $this->assertSame(
            [$c->id => 0, $a->id => 1, $b->id => 2],
            $gallery->fresh()->images->mapWithKeys(fn (Image $image) => [$image->id => $image->pivot->sort_order])->all()
        );
    }

    public function test_gallery_can_be_saved_with_its_own_key(): void
    {
        $gallery = PhotoGallery::factory()->create(['key' => 'main_slider']);
        PhotoGallery::factory()->create(['key' => 'page_gallery']);

        $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery), [
            'title' => 'Слайдер', 'key' => 'main_slider', 'redirect_after' => FormAction::Save->value,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery), [
            'title' => 'Слайдер', 'key' => 'page_gallery', 'redirect_after' => FormAction::Save->value,
        ])->assertSessionHasErrors('key');
    }

    public function test_deleted_gallery_with_reserved_key_can_be_restored(): void
    {
        $gallery = PhotoGallery::factory()->create(['key' => 'main_slider']);

        $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $gallery));

        $trashed = $this->actingAs($this->admin)->get(route('admin.gallery.index', ['trashed' => 1]));
        $this->assertSame([$gallery->id], collect($trashed->viewData('gallery')->items())->pluck('id')->all());
        $trashed->assertSee(route('admin.gallery.restore', $gallery->id), false);

        $this->actingAs($this->admin)->patch(route('admin.gallery.restore', $gallery))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertNotSoftDeleted($gallery);
    }

    public function test_guest_cannot_restore_gallery(): void
    {
        $gallery = PhotoGallery::factory()->create();
        $gallery->delete();

        $this->patch(route('admin.gallery.restore', $gallery))->assertRedirect(route('login'));

        $this->assertSoftDeleted($gallery);
    }

    public function test_publish_can_be_updated(): void
    {
        $gallery = PhotoGallery::factory()->create(['publish' => false]);

        $this->actingAs($this->admin)->post(route('admin.gallery.publish', $gallery), ['publish' => true])->assertNoContent();

        $this->assertTrue($gallery->fresh()->publish);
    }

    public function test_key_taken_by_concurrent_save_gives_form_error_instead_of_server_error(): void
    {
        // Інший запит займає ключ між перевіркою й записом
        PhotoGallery::saving(function (PhotoGallery $gallery): void {
            if ($gallery->title === 'Слайдер') {
                PhotoGallery::factory()->create(['title' => 'Суперник', 'key' => $gallery->key]);
            }
        });

        $this->actingAs($this->admin)
            ->post(route('admin.gallery.store'), ['title' => 'Слайдер', 'key' => 'main_slider'])
            ->assertSessionHasErrors(['key' => 'Цей ключ щойно зайняла інша галерея. Вкажіть інший ключ.']);

        $gallery = PhotoGallery::factory()->create(['title' => 'Стара', 'key' => 'old_key']);

        $this->actingAs($this->admin)
            ->patch(route('admin.gallery.update', $gallery), ['title' => 'Слайдер', 'key' => 'page_gallery'])
            ->assertSessionHasErrors('key');

        $this->assertSame(['Стара'], PhotoGallery::query()->pluck('title')->all());
    }

    public function test_empty_image_lists_are_rejected_instead_of_server_error(): void
    {
        $record = PhotoGallery::factory()->create();
        $data = ['title' => 'Галерея', 'key' => 'new_key'];

        foreach (['images', 'images_uploads'] as $field) {
            $this->actingAs($this->admin)->post(route('admin.gallery.store'), [...$data, $field => ''])->assertSessionHasErrors($field);
            $this->actingAs($this->admin)->patch(route('admin.gallery.update', $record), [...$data, $field => ''])->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('photo_galleries', 1);
    }

    public function test_empty_publish_is_rejected_instead_of_server_error(): void
    {
        $record = PhotoGallery::factory()->create(['publish' => true]);
        $admin = $this->actingAs($this->admin);

        $admin->post(route('admin.gallery.store'), ['title' => 'Галерея', 'key' => 'new_key', 'publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.gallery.publish', $record), ['publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.gallery.publish', $record))->assertSessionHasErrors('publish');

        $this->assertDatabaseCount('photo_galleries', 1);
        $this->assertTrue($record->fresh()->publish);
    }

    public function test_outdated_form_keeps_photo_added_after_it_was_opened_at_the_end(): void
    {
        $gallery = PhotoGallery::factory()->create();
        [$a, $b, $added] = Image::factory()->count(3)->create()->all();
        $gallery->images()->attach([$a->id, $b->id, $added->id]);

        $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery), [
            'title' => $gallery->title,
            'key' => $gallery->key,
            'loaded_images' => "{$a->id},{$b->id}",
            'images' => [$b->id, $a->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$b->id, $a->id, $added->id], $gallery->fresh()->images->pluck('id')->all());
    }

    public function test_renamed_gallery_gets_new_description_of_its_photos(): void
    {
        $gallery = PhotoGallery::factory()->create(['title' => 'Стара назва']);
        $image = Image::factory()->create(['alt' => 'Стара назва']);
        $gallery->images()->attach($image->id);

        $this->actingAs($this->admin)->patch(route('admin.gallery.update', $gallery), [
            'title' => 'Нова назва', 'key' => $gallery->key, 'images' => [$image->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Нова назва', $image->fresh()->alt);
    }

    public function test_array_instead_of_key_gives_form_error_instead_of_server_error(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.gallery.create'))
            ->followingRedirects()
            ->post(route('admin.gallery.store'), ['title' => 'Галерея', 'key' => ['x']])
            ->assertOk()
            ->assertViewHas('errors', fn ($errors) => $errors->has('key'));
    }
}
