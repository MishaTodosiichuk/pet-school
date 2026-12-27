<?php

namespace Tests\Feature\Admin;

use App\Data\NewsData;
use App\Enums\FormAction;
use App\Http\Requests\News\StoreRequest;
use App\Models\Image;
use App\Models\News;
use App\Models\User;
use App\Services\Image\ImageServiceInterface;
use App\Services\News\NewsService;
use App\Services\News\NewsServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

class NewsControllerTest extends TestCase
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
        News::factory()->create([
            'title' => 'Головне меню',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.news.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.news.index');
        $response->assertViewHas(['news', 'tableConfig', 'breadcrumbs']);
    }

    public function test_index_lists_news_as_data_objects(): void
    {
        News::factory()->create();

        $news = $this->actingAs($this->admin)->get(route('admin.news.index'))->viewData('news');

        $this->assertInstanceOf(NewsData::class, $news->first());
    }

    public function test_news_service_is_bound_as_singleton(): void
    {
        $service = app(NewsServiceInterface::class);

        $this->assertInstanceOf(NewsService::class, $service);
        $this->assertSame($service, app(NewsServiceInterface::class));
    }

    public function test_create_form_has_publish_off_and_empty_gallery(): void
    {
        $fields = $this->actingAs($this->admin)->get(route('admin.news.create'))->viewData('formConfig')['fields'];

        $this->assertNull($fields['publish']['value']);
        $this->assertSame('images[]', $fields['images']['name']);
        $this->assertSame([], $fields['images']['value']);
        $this->assertArrayNotHasKey('images', $fields['images']);
    }

    public function test_edit_form_shows_attached_images(): void
    {
        $news = News::factory()->create();
        $image = Image::factory()->create(['url' => '/storage/uploads/news/a.jpg', 'alt' => 'Фото']);
        $news->images()->attach($image->id);

        $response = $this->actingAs($this->admin)->get(route('admin.news.edit', $news));

        $field = $response->viewData('formConfig')['fields']['images'];
        $this->assertSame([$image->id], $field['value']);
        $this->assertSame([['id' => $image->id, 'url' => '/storage/uploads/news/a.jpg', 'alt' => 'Фото']], $field['images']);
        $response->assertSee('value="'.$image->id.'"', false);
    }

    public function test_create_page_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.news.create'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.news.create');
        $response->assertViewHas(['breadcrumbs', 'formConfig']);
    }

    public function test_edit_page_is_displayed(): void
    {
        $news = News::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.news.edit', $news->id));

        $response->assertOk();
        $response->assertViewIs('admin.pages.news.edit');
        $response->assertViewHas(['news', 'breadcrumbs', 'formConfig']);
    }

    public function test_news_can_be_created(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'Footer news',
            'slug' => '',
            'description' => 'Test description',
            'publish' => true,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', [
            'title' => 'Footer news',
            'slug' => 'footer-news',
            'description' => 'Test description',
            'publish' => true,
        ]);
    }

    public function test_news_can_be_updated(): void
    {
        $news = News::factory()->create([
            'title' => 'Old title',
            'slug' => 'old-title',
            'publish' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => 'New title',
            'slug' => 'new-title',
            'description' => 'Test news description',
            'publish' => false,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'title' => 'New title',
            'slug' => 'new-title',
            'description' => 'Test news description',
            'publish' => false,
        ]);
    }

    public function test_news_can_be_deleted(): void
    {
        $news = News::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('admin.news.destroy', $news));

        $response->assertRedirect(route('admin.news.index'));

        $this->assertSoftDeleted('news', [
            'id' => $news->id,
        ]);
    }

    public function test_publish_can_be_updated(): void
    {
        $news = News::factory()->create([
            'publish' => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.news.publish', $news), [
            'publish' => true,
        ]);

        $response->assertNoContent();

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'publish' => true,
        ]);
    }

    public function test_index_can_search_news(): void
    {
        News::factory()->create([
            'title' => 'Header news',
        ]);

        News::factory()->create([
            'title' => 'Footer news',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.news.index', [
            'query' => 'Header',
        ]));

        $response->assertOk();

        $news = $response->viewData('news');

        $this->assertCount(1, $news);
        $this->assertSame('Header news', $news->first()->title);
    }

    public function test_news_can_be_created_with_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('news.jpg');

        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'News with image',
            'slug' => '',
            'description' => 'Test description',
            'publish' => true,
            'images_uploads' => [$file],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $news = News::query()->where('slug', 'news-with-image')->first();

        $this->assertNotNull($news);
        $this->assertDatabaseCount('images', 1);

        $image = Image::query()->first();
        $this->assertNotNull($image);

        $this->assertDatabaseHas('image_news', [
            'news_id' => $news->id,
            'image_id' => $image->id,
        ]);

        $this->assertCount(1, $news->fresh()->images);

        Storage::disk('public')->assertExists(
            str_replace('/storage/', '', $image->url)
        );
    }

    /**
     * PNG з потрібними розмірами лише в заголовку: справжнє зображення такої площі займало б сотні мегабайтів.
     */
    private function imageWithSize(int $width, int $height): UploadedFile
    {
        $header = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$header.pack('N', crc32('IHDR'.$header));

        return UploadedFile::fake()->createWithContent('photo.png', $png);
    }

    public function test_image_area_is_limited_but_phone_photos_are_accepted(): void
    {
        $rules = ['photo' => (new StoreRequest)->rules()['images_uploads.*']];

        foreach ([[4032, 3024], [4080, 3060], [4000, 4000]] as [$width, $height]) {
            $this->assertTrue(Validator::make(['photo' => $this->imageWithSize($width, $height)], $rules)->passes(), "{$width}x{$height}");
        }

        $this->assertSame(
            ['Зображення завелике: 4001 × 4000 пікселів. Дозволено до 16 мегапікселів.'],
            Validator::make(['photo' => $this->imageWithSize(4001, 4000)], $rules)->errors()->get('photo'),
        );
    }

    public function test_too_many_images_at_once_are_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'Багато фото',
            'description' => 'Опис',
            'images_uploads' => array_fill(0, ImageServiceInterface::MAX_UPLOADS + 1, UploadedFile::fake()->image('a.jpg')),
        ])->assertSessionHasErrors(['images_uploads' => 'Поле «Нові зображення»: не більше ніж 20 за один раз.']);
    }

    public function test_news_is_not_created_when_its_images_fail_to_process(): void
    {
        $this->mock(ImageServiceInterface::class)
            ->shouldReceive('syncImages')
            ->andThrow(new RuntimeException('GD failed'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin)->post(route('admin.news.store'), [
                'title' => 'Новина з фото',
                'description' => 'Опис',
                'redirect_after' => 'save',
            ]);
            $this->fail('Очікувався виняток обробки зображення');
        } catch (RuntimeException $exception) {
            $this->assertSame('GD failed', $exception->getMessage());
        }

        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_can_be_updated_with_image(): void
    {
        Storage::fake('public');

        $news = News::factory()->create([
            'title' => 'Old title',
            'slug' => 'old-title',
            'description' => 'Old description',
            'publish' => true,
        ]);

        $file = UploadedFile::fake()->image('updated.jpg');

        $response = $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => 'Updated news',
            'slug' => 'updated-news',
            'description' => 'Updated description',
            'publish' => true,
            'images_uploads' => [$file],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $news->refresh();

        $this->assertDatabaseCount('images', 1);
        $this->assertCount(1, $news->images);

        $image = $news->images()->first();

        $this->assertDatabaseHas('image_news', [
            'news_id' => $news->id,
            'image_id' => $image->id,
        ]);

        Storage::disk('public')->assertExists(
            str_replace('/storage/', '', $image->url)
        );
    }

    public function test_existing_image_can_be_attached_to_news(): void
    {
        Storage::fake('public');

        $image = Image::factory()->create([
            'url' => '/storage/uploads/news/test.jpg',
            'disk' => 'public',
            'mime_type' => 'image/jpeg',
            'size' => 100,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'News with existing image',
            'slug' => '',
            'description' => 'Test description',
            'publish' => true,
            'images' => [$image->id],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $news = News::query()->where('slug', 'news-with-existing-image')->first();

        $this->assertNotNull($news);

        $this->assertDatabaseHas('image_news', [
            'news_id' => $news->id,
            'image_id' => $image->id,
        ]);

        $this->assertCount(1, $news->images);
    }

    public function test_images_can_be_detached_from_news(): void
    {
        Storage::fake('public');

        $news = News::factory()->create();
        $image1 = Image::factory()->create();
        $image2 = Image::factory()->create();

        $news->images()->attach([$image1->id, $image2->id]);
        $this->assertCount(2, $news->images);

        $response = $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => $news->title,
            'slug' => $news->slug,
            'description' => $news->description,
            'publish' => $news->publish,
            'loaded_images' => "{$image1->id},{$image2->id}",
            'images' => [$image1->id],
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('image_news', ['news_id' => $news->id, 'image_id' => $image1->id]);
        $this->assertDatabaseMissing('image_news', ['news_id' => $news->id, 'image_id' => $image2->id]);
        $this->assertCount(1, $news->fresh()->images);
    }

    public function test_news_store_validation_fails_without_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => '',
            'description' => '',
        ]);

        $response->assertSessionHasErrors(['title']);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_description_with_image_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'News with inline image',
            'slug' => '',
            'description' => '<p>Текст</p><img src="data:image/png;base64,iVBORw0KGgo=">',
            'publish' => true,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertSessionHasErrors(['description' => 'Опис не може містити зображень: додайте їх у поле зображень новини.']);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_upload_error_is_shown_under_images_field(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.news.create'))
            ->followingRedirects()
            ->post(route('admin.news.store'), [
                'title' => 'News with a document instead of image',
                'description' => 'Test description',
                'images_uploads' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
                'redirect_after' => FormAction::SaveAndClose->value,
            ]);

        $error = $response->viewData('errors')->first('images_uploads.0');
        $this->assertNotEmpty($error);
        $response->assertSee('<span class="text-danger small d-block">'.e($error).'</span>', false);
    }

    public function test_legacy_news_with_image_in_description_can_be_saved_while_description_is_unchanged(): void
    {
        // Опис, збережений до заборони зображень
        $description = "<p>Текст</p>\n<img src=\"data:image/png;base64,iVBORw0KGgo=\">";
        $news = News::factory()->create(['title' => 'Old title', 'description' => $description]);

        // Браузер надсилає переноси рядків textarea як \r\n: опис той самий
        $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => 'New title',
            'slug' => $news->slug,
            'description' => str_replace("\n", "\r\n", $description),
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', ['id' => $news->id, 'title' => 'New title']);

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => 'Newer title',
            'slug' => $news->slug,
            'description' => $description.'<p>Ще</p>',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['description' => 'Опис не може містити зображень: додайте їх у поле зображень новини.']);

        $this->assertDatabaseHas('news', ['id' => $news->id, 'title' => 'New title']);
    }

    public function test_edit_form_does_not_bring_back_removed_images_after_validation_error(): void
    {
        $news = News::factory()->create();
        $kept = Image::factory()->create();
        $removed = Image::factory()->create();
        $news->images()->attach([$kept->id, $removed->id]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.news.edit', $news))
            ->followingRedirects()
            ->patch(route('admin.news.update', $news), [
                'title' => '',
                'description' => 'Опис',
                'images' => [$kept->id],
            ]);

        $field = $response->viewData('formConfig')['fields']['images'];
        $this->assertSame([$kept->id], array_column($field['images'], 'id'));
    }

    public function test_edit_form_shows_no_images_after_validation_error_when_all_were_removed(): void
    {
        $news = News::factory()->create();
        $news->images()->attach(Image::factory()->create()->id);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.news.edit', $news))
            ->followingRedirects()
            ->patch(route('admin.news.update', $news), [
                'title' => '',
                'description' => 'Опис',
            ]);

        $this->assertSame([], $response->viewData('formConfig')['fields']['images']['images']);
    }

    public function test_news_update_validation_fails_without_title(): void
    {
        $news = News::factory()->create(['title' => 'Початкова новина']);

        $response = $this->actingAs($this->admin)->patch(route('admin.news.update', $news->id), [
            'title' => '',
            'description' => 'Новий опис',
        ]);

        $response->assertSessionHasErrors(['title']);

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'title' => 'Початкова новина',
        ]);
    }

    public function test_guest_cannot_access_news_admin_routes(): void
    {
        $news = News::factory()->create();
        $this->get(route('admin.news.index'))->assertRedirect('/login');
        $this->post(route('admin.news.store'), [])->assertRedirect('/login');
        $this->delete(route('admin.news.destroy', $news->id))->assertRedirect('/login');
    }

    public function test_redirect_after_sent_as_array_falls_back_to_index_instead_of_error(): void
    {
        $news = News::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [
            'title' => 'Оновлена новина',
            'description' => 'Опис',
            'redirect_after' => ['save'],
        ])->assertRedirect(route('admin.news.index'));
    }

    public function test_index_search_by_number_matches_exact_id_and_lists_show_newest_first(): void
    {
        $first = News::factory()->create(['title' => 'Перша']);
        News::factory()->count(10)->create();
        $eleventh = News::factory()->create(['title' => 'Одинадцята']);

        $found = $this->actingAs($this->admin)
            ->get(route('admin.news.index', ['query' => (string) $first->id]))
            ->viewData('news');

        $this->assertSame([$first->id], collect($found->items())->pluck('id')->all());

        $byTitle = $this->actingAs($this->admin)
            ->get(route('admin.news.index', ['query' => 'Одинадцята']))
            ->viewData('news');

        $this->assertSame([$eleventh->id], collect($byTitle->items())->pluck('id')->all());

        $ids = collect($this->actingAs($this->admin)->get(route('admin.news.index'))->viewData('news')->items())->pluck('id')->all();
        $sorted = $ids;
        rsort($sorted);
        $this->assertSame($sorted, $ids);
        $this->assertSame($eleventh->id, $ids[0]);
    }

    public function test_slug_generated_from_title_is_unique_including_deleted_news(): void
    {
        News::factory()->create(['title' => 'Свято', 'slug' => 'sviato'])->delete();
        News::factory()->create(['title' => 'Свято', 'slug' => 'sviato-2']);

        $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'Свято',
            'slug' => '',
            'description' => 'Опис',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertRedirect(route('admin.news.index'));

        $this->assertSame(1, News::where('slug', 'sviato-3')->count());
    }

    public function test_slug_generated_on_update_keeps_own_slug_free(): void
    {
        $news = News::factory()->create(['title' => 'Свято', 'slug' => 'sviato']);

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [
            'title' => 'Свято',
            'slug' => '',
            'description' => 'Опис',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertRedirect(route('admin.news.index'));

        $this->assertSame('sviato', $news->fresh()->slug);
    }

    public function test_slug_generated_from_long_title_fits_slug_limit(): void
    {
        $title = str_repeat('Щасливе свято ', 10);

        $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => mb_substr($title, 0, 150),
            'slug' => '',
            'description' => 'Опис',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertRedirect(route('admin.news.index'));

        $slug = News::sole()->slug;
        $this->assertLessThanOrEqual(100, strlen($slug));
        $this->assertStringEndsNotWith('-', $slug);
    }

    public function test_slug_is_not_empty_when_title_has_no_letters_or_digits(): void
    {
        $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => '!!!',
            'description' => 'Опис',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertRedirect(route('admin.news.index'));

        $this->assertMatchesRegularExpression('/^[a-z0-9]{8}$/', News::sole()->slug);
    }

    public function test_news_with_very_short_title_slug_can_be_saved_again(): void
    {
        $data = ['title' => '№ 1', 'description' => 'Опис'];

        $this->actingAs($this->admin)->post(route('admin.news.store'), $data)->assertSessionHasNoErrors();

        $news = News::sole();
        $this->assertMatchesRegularExpression('/^1-[a-z0-9]{8}$/', $news->slug);

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [...$data, 'slug' => $news->slug])
            ->assertSessionHasNoErrors();
    }

    public function test_search_treats_percent_and_underscore_as_plain_characters(): void
    {
        $exact = News::factory()->create(['title' => 'Знижка 50% на_все']);
        News::factory()->create(['title' => 'Знижка 500 гривень']);
        News::factory()->create(['title' => 'Знижка 50x нaXвсе']);

        foreach (['50%', 'на_все'] as $query) {
            $found = $this->actingAs($this->admin)->get(route('admin.news.index', ['query' => $query]))->viewData('news');

            $this->assertSame([$exact->id], collect($found->items())->pluck('id')->all(), $query);
        }
    }

    public function test_deleted_news_is_listed_separately_and_can_be_restored(): void
    {
        $kept = News::factory()->create(['title' => 'Жива']);
        $deleted = News::factory()->create(['title' => 'Видалена']);

        $this->actingAs($this->admin)->delete(route('admin.news.destroy', $deleted));

        $active = $this->actingAs($this->admin)->get(route('admin.news.index'));
        $this->assertSame([$kept->id], collect($active->viewData('news')->items())->pluck('id')->all());
        $active->assertSee(route('admin.news.index').'?trashed=1', false);

        $trashed = $this->actingAs($this->admin)->get(route('admin.news.index', ['trashed' => 1]));
        $this->assertSame([$deleted->id], collect($trashed->viewData('news')->items())->pluck('id')->all());
        $trashed->assertSee(route('admin.news.restore', $deleted->id), false);
        $trashed->assertDontSee(route('admin.news.edit', $deleted->id), false);

        $this->actingAs($this->admin)->patch(route('admin.news.restore', $deleted->id))
            ->assertRedirect(route('admin.news.index'));

        $this->assertNotSoftDeleted($deleted);
    }

    public function test_guest_cannot_restore_news(): void
    {
        $news = News::factory()->create();
        $news->delete();

        $this->patch(route('admin.news.restore', $news->id))->assertRedirect(route('login'));

        $this->assertSoftDeleted($news);
    }

    public function test_slug_with_characters_that_break_the_address_is_rejected(): void
    {
        foreach (['sviato/2026', 'sviato?x', 'sviato#x', 'sviato 2026'] as $slug) {
            $this->actingAs($this->admin)
                ->post(route('admin.news.store'), ['title' => 'Свято', 'slug' => $slug, 'description' => 'Опис'])
                ->assertSessionHasErrors(['slug' => 'Слаг може містити лише літери, цифри, дефіс і підкреслення.']);
        }

        $this->actingAs($this->admin)
            ->post(route('admin.news.store'), ['title' => 'Свято', 'slug' => 'свято_2026-A', 'description' => 'Опис'])
            ->assertSessionHasNoErrors();
    }

    public function test_news_with_legacy_slug_can_be_saved_while_slug_is_unchanged(): void
    {
        $news = News::factory()->create(['slug' => 'sviato/2026']);
        $data = ['title' => 'Нова назва', 'description' => 'Опис'];

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [...$data, 'slug' => 'sviato/2026'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [...$data, 'slug' => 'sviato/2027'])
            ->assertSessionHasErrors('slug');

        $this->assertSame('sviato/2026', $news->fresh()->slug);
    }

    public function test_news_with_legacy_short_slug_can_be_saved_while_slug_is_unchanged(): void
    {
        $news = News::factory()->create(['slug' => '1']);
        $data = ['title' => 'Нова назва', 'description' => 'Опис'];

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [...$data, 'slug' => '1'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [...$data, 'slug' => '2'])
            ->assertSessionHasErrors('slug');

        $this->assertSame('1', $news->fresh()->slug);
        $this->assertSame('Нова назва', $news->fresh()->title);
    }

    public function test_only_youtube_and_vimeo_videos_can_be_embedded(): void
    {
        $post = fn (string $src) => $this->actingAs($this->admin)->post(route('admin.news.store'), [
            'title' => 'Відео',
            'description' => '<p><iframe frameborder="0" src="'.$src.'" width="640"></iframe></p>',
        ]);

        foreach (['//www.youtube.com/embed/abc', 'https://www.youtube-nocookie.com/embed/abc', '//player.vimeo.com/video/1'] as $src) {
            $post($src)->assertSessionHasNoErrors();
        }

        foreach (['//www.dailymotion.com/embed/video/x', 'https://www.facebook.com/plugins/video.php?href=x', ''] as $src) {
            $post($src)->assertSessionHasErrors('description');
        }
    }

    public function test_index_shows_description_as_text_without_tags(): void
    {
        News::factory()->create(['description' => '<p>Пер<b>ший</b></p><p>Рибалка &amp; похід</p>']);

        $this->actingAs($this->admin)->get(route('admin.news.index'))
            ->assertSee('Перший Рибалка & похід')
            ->assertDontSee('<p>Пер');
    }

    public function test_news_images_keep_the_order_they_were_attached_in(): void
    {
        $news = News::factory()->create();
        [$first, $second] = Image::factory()->count(2)->create()->all();
        $news->images()->attach($second->id);
        $news->images()->attach($first->id);

        $this->assertSame([$second->id, $first->id], $news->images()->pluck('images.id')->all());
        $this->assertStringContainsString('order by "image_news"."id"', $news->images()->toSql());
    }

    public function test_form_knows_how_large_request_php_accepts(): void
    {
        $limit = ini_parse_quantity(ini_get('post_max_size'));

        $this->actingAs($this->admin)->get(route('admin.news.create'))
            ->assertSee('data-max-bytes="'.$limit.'"', false);
    }

    public function test_empty_image_lists_are_rejected_instead_of_server_error(): void
    {
        $record = News::factory()->create();
        $data = ['title' => 'Новина', 'description' => 'Опис'];

        foreach (['images', 'images_uploads'] as $field) {
            $this->actingAs($this->admin)->post(route('admin.news.store'), [...$data, $field => ''])->assertSessionHasErrors($field);
            $this->actingAs($this->admin)->patch(route('admin.news.update', $record), [...$data, $field => ''])->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('news', 1);
    }

    public function test_empty_publish_is_rejected_instead_of_server_error(): void
    {
        $record = News::factory()->create(['publish' => true]);
        $admin = $this->actingAs($this->admin);

        $admin->post(route('admin.news.store'), ['title' => 'Новина', 'description' => 'Опис', 'publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.news.publish', $record), ['publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.news.publish', $record))->assertSessionHasErrors('publish');

        $this->assertDatabaseCount('news', 1);
        $this->assertTrue($record->fresh()->publish);
    }

    public function test_outdated_form_does_not_delete_photo_added_after_it_was_opened(): void
    {
        $news = News::factory()->create();
        [$known, $added] = Image::factory()->count(2)->create()->all();
        $news->images()->attach($known->id);

        $this->actingAs($this->admin)->get(route('admin.news.edit', $news))
            ->assertSee('name="loaded_images" value="'.$known->id.'"', false);

        // Тим часом фото додали в іншій вкладці, а тут прибрали єдине відоме
        $news->images()->attach($added->id);

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [
            'title' => 'Новина',
            'slug' => $news->slug,
            'description' => 'Опис',
            'loaded_images' => (string) $known->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame([$added->id], $news->fresh()->images->pluck('id')->all());
        $this->assertModelExists($added);
        $this->assertModelMissing($known);
    }

    public function test_photo_that_cannot_be_decoded_gives_form_error_instead_of_server_error(): void
    {
        Storage::fake('public');

        ob_start();
        imagepng(imagecreatetruecolor(300, 200));
        $png = ob_get_clean();

        // Заголовок цілий, тож правила image і mimes файл пропускають, але даних бракує
        $broken = UploadedFile::fake()->createWithContent('foto.png', substr($png, 0, 60));

        $this->actingAs($this->admin)
            ->from(route('admin.news.create'))
            ->followingRedirects()
            ->post(route('admin.news.store'), [
                'title' => 'Свято школи',
                'description' => 'Опис',
                'images_uploads' => [UploadedFile::fake()->image('ok.jpg'), $broken],
            ])
            ->assertOk()
            ->assertSee('Фото «foto.png» пошкоджене або анімоване.')
            ->assertSee('value="Свято школи"', false);

        $this->assertDatabaseCount('news', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_renamed_news_gets_new_description_of_its_photos_but_keeps_custom_one(): void
    {
        $news = News::factory()->create(['title' => 'Свято букавря']);
        $fromTitle = Image::factory()->create(['alt' => 'Свято букавря']);
        $custom = Image::factory()->create(['alt' => 'Перший клас']);
        $foreign = Image::factory()->create(['alt' => 'Свято букавря']);
        $news->images()->attach([$fromTitle->id, $custom->id]);

        $this->actingAs($this->admin)->patch(route('admin.news.update', $news), [
            'title' => 'Свято букваря',
            'slug' => $news->slug,
            'description' => 'Опис',
            'images' => [$fromTitle->id, $custom->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Свято букваря', $fromTitle->fresh()->alt);
        $this->assertSame('Перший клас', $custom->fresh()->alt);
        $this->assertSame('Свято букавря', $foreign->fresh()->alt);
    }

    public function test_array_instead_of_text_gives_form_error_instead_of_server_error(): void
    {
        $news = News::factory()->create();

        foreach (['title', 'slug', 'description', 'publish', 'loaded_images'] as $field) {
            $this->actingAs($this->admin)
                ->from(route('admin.news.edit', $news))
                ->followingRedirects()
                ->patch(route('admin.news.update', $news), ['title' => 'Новина', 'description' => 'Опис', $field => ['x']])
                ->assertOk()
                ->assertViewIs('admin.pages.news.edit')
                ->assertViewHas('errors', fn ($errors) => $errors->has($field));
        }
    }

    public function test_empty_list_says_there_are_no_records(): void
    {
        $this->actingAs($this->admin)->get(route('admin.news.index'))
            ->assertSee('Записів немає')
            ->assertDontSee('Показано від');

        News::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.news.index'))
            ->assertSee('Показано від 1 до 1 з 1')
            ->assertDontSee('Записів немає');
    }
}
