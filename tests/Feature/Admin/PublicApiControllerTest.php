<?php

namespace Tests\Feature\Admin;

use App\Models\Contact;
use App\Models\Feedback;
use App\Models\Image;
use App\Models\Menu;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PhotoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicApiControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createNewsWithRelations(array $attributes = []): News
    {
        $attributes = array_merge([
            'publish' => true,
            'views_count' => 0,
        ], $attributes);

        $news = News::factory()->create($attributes);

        $image = Image::factory()->create([
            'url' => '/storage/uploads/default.jpg',
            'alt' => 'Test Image',
        ]);

        $news->images()->attach($image->id);

        return $news->fresh(['images']);
    }

    public function test_get_menu_returns_success_and_correct_structure(): void
    {
        $root = Menu::factory()->create(['title' => 'Про заклад', 'slug' => 'pro-zaklad', 'publish' => true]);
        Menu::factory()->create(['title' => 'Історія', 'slug' => 'istoriia', 'publish' => true, 'parent_id' => $root->id]);
        Menu::factory()->create(['title' => 'Чернетка', 'slug' => 'chernetka', 'publish' => false, 'parent_id' => $root->id]);
        Menu::factory()->create(['title' => 'Прихований', 'slug' => 'prykhovanyi', 'publish' => false]);

        $response = $this->getJson(route('get-menu'));

        $response->assertStatus(200);
        $response->assertExactJson(['data' => [[
            'title' => 'Про заклад',
            'slug' => 'pro-zaklad',
            'children' => [['title' => 'Історія', 'slug' => 'istoriia']],
        ]]]);
    }

    public function test_get_news_returns_published_news(): void
    {
        $this->createNewsWithRelations(['title' => 'Новина 1', 'publish' => true]);
        $this->createNewsWithRelations(['title' => 'Чернетка', 'publish' => false]);

        $response = $this->getJson(route('get.index.news'));

        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Новина 1']);
        $response->assertJsonMissing(['title' => 'Чернетка']);
    }

    public function test_get_news_all_data_returns_success_and_filters_by_date(): void
    {
        $newsToday = $this->createNewsWithRelations([
            'title' => 'Сьогоднішня новина',
            'created_at' => now(),
        ]);

        $newsOld = $this->createNewsWithRelations([
            'title' => 'Стара новина',
            'created_at' => now()->subDays(10),
        ]);

        $response = $this->getJson(route('get.index.news'));
        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Сьогоднішня новина']);

        $filterData = [
            'start-date' => now()->subDays(2)->format('Y-m-d'),
            'end-date' => now()->format('Y-m-d'),
        ];

        $responseWithFilter = $this->getJson(route('get.index.news', $filterData));
        $responseWithFilter->assertStatus(200);
        $responseWithFilter->assertJsonFragment(['title' => 'Сьогоднішня новина']);
        $responseWithFilter->assertJsonMissing(['title' => 'Стара новина']);
    }

    public function test_get_news_show_single_by_slug(): void
    {
        $news = $this->createNewsWithRelations([
            'title' => 'Свіжа новина',
            'slug' => 'svizha-novyna',
            'publish' => true,
        ]);

        $response = $this->getJson(route('get.show.news', ['slug' => $news->slug]));

        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Свіжа новина']);
    }

    public function test_get_news_show_single_throws_404_if_not_published_or_missing(): void
    {
        $unpublishedNews = $this->createNewsWithRelations([
            'title' => 'Прихована новина',
            'slug' => 'hidden-news',
            'publish' => false,
        ]);

        $response = $this->getJson(route('get.show.news', ['slug' => $unpublishedNews->slug]));
        $response->assertStatus(404);
    }

    public function test_increment_news_views_updates_database_and_uses_cache(): void
    {
        Cache::spy();

        $news = $this->createNewsWithRelations([
            'slug' => 'test-news-views',
            'views_count' => 0,
        ]);

        $response = $this->postJson("/api/news/{$news->slug}/views");

        $response->assertStatus(200);
        $response->assertJson(['status' => '200']);
        $this->assertEquals(1, $news->fresh()->views_count);

        $cacheKey = 'viewed_news_'.$news->id.'_127.0.0.1';
        Cache::shouldReceive('has')->with($cacheKey)->andReturn(true);

        $this->postJson("/api/news/{$news->slug}/views");
        $this->assertEquals(1, $news->fresh()->views_count);
    }

    public function test_repeated_view_from_same_ip_is_counted_again_only_after_a_day(): void
    {
        $news = $this->createNewsWithRelations(['slug' => 'daily-views', 'views_count' => 0]);

        $this->postJson("/api/news/{$news->slug}/views")->assertOk();
        $this->assertSame(1, $news->fresh()->views_count);

        $this->travel(23)->hours();
        $this->postJson("/api/news/{$news->slug}/views")->assertOk();
        $this->assertSame(1, $news->fresh()->views_count);

        $this->travel(2)->hours();
        $this->postJson("/api/news/{$news->slug}/views")->assertOk();
        $this->assertSame(2, $news->fresh()->views_count);
    }

    public function test_increment_views_of_unpublished_news_returns_404_and_keeps_counter(): void
    {
        $news = $this->createNewsWithRelations([
            'slug' => 'draft-news',
            'publish' => false,
            'views_count' => 5,
        ]);

        $this->postJson("/api/news/{$news->slug}/views")->assertNotFound();

        $this->assertSame(5, $news->fresh()->views_count);
    }

    public function test_get_main_gallery_returns_success(): void
    {
        $gallery = PhotoGallery::factory()->create([
            'title' => 'Головна галерея',
            'key' => 'main_slider',
            'publish' => true,
        ]);

        $image = Image::factory()->create([
            'url' => '/storage/test.jpg',
            'alt' => 'Test Alt',
            'width' => 1920,
            'height' => 1080,
        ]);

        $gallery->images()->attach($image->id);

        $response = $this->getJson(route('get-main-gallery'));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'title' => 'Головна галерея',
            'url' => '/storage/test.jpg',
        ]);
    }

    public function test_get_page_gallery_returns_success(): void
    {
        $gallery = PhotoGallery::factory()->create([
            'title' => 'Галерея сторінки',
            'key' => 'page_gallery',
            'publish' => true,
        ]);

        $image = Image::factory()->create([
            'url' => '/storage/page-test.jpg',
            'alt' => 'Page Alt',
            'width' => 1200,
            'height' => 800,
        ]);

        $gallery->images()->attach($image->id);

        $response = $this->getJson(route('get-page-gallery'));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'title' => 'Галерея сторінки',
            'url' => '/storage/page-test.jpg',
        ]);
    }

    public function test_get_contact_info_returns_success(): void
    {
        Contact::factory()->create([
            'phone_number' => '+380501112233',
            'email' => 'info@company.com',
        ]);

        $response = $this->getJson(route('get-contact-info'));

        $response->assertStatus(200);
        $response->assertJsonFragment(['email' => 'info@company.com']);
        $this->assertSame(
            ['code_edrpou', 'zip_code', 'address', 'schedule', 'email', 'phone_number', 'head_institution'],
            array_keys($response->json('data'))
        );
    }

    public function test_get_random_images_returns_success(): void
    {
        Image::factory()->count(5)->create();

        $response = $this->getJson(route('get-random-images'));

        $response->assertStatus(200);
    }

    public function test_store_contact_feedback_saves_data_and_validates(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9]),
        ]);

        $feedbackData = [
            'name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '+380990000000',
            'message' => 'Мене цікавить співпраця.',
            'captcha' => 'valid-captcha-string',
        ];

        $response = $this->postJson(route('contact-feedback'), $feedbackData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('feedback', [
            'email' => 'test@example.com',
            'name' => 'Test',
        ]);
    }

    public function test_store_contact_feedback_without_phone_keeps_timestamps(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9]),
        ]);

        $response = $this->postJson(route('contact-feedback'), [
            'name' => 'Без телефону',
            'email' => 'no-phone@example.com',
            'message' => 'Повідомлення без номера телефону.',
            'captcha' => 'valid-captcha-string',
        ]);

        $response->assertOk();
        $response->assertExactJson(['message' => 'Дякуємо! Ваше повідомлення отримано.']);

        $feedback = Feedback::query()->where('email', 'no-phone@example.com')->firstOrFail();
        $this->assertNull($feedback->phone);
        $this->assertNotNull($feedback->created_at);
    }

    public function test_store_contact_feedback_rejects_low_recaptcha_score(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.1]),
        ]);

        $response = $this->postJson(route('contact-feedback'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Мене цікавить співпраця.',
            'captcha' => 'low-score-captcha-string',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('captcha');
        $this->assertDatabaseMissing('feedback', ['email' => 'test@example.com']);
    }

    public function test_get_page_info_by_slug_returns_resolved_menu_with_page_and_blocks(): void
    {
        $page = Page::factory()->create(['title' => 'Про компанію']);

        Menu::factory()->create([
            'slug' => 'about-us',
            'page_id' => $page->id,
        ]);

        $block = PageBlock::factory()->create([
            'page_id' => $page->id,
            'publish' => true,
            'sort_order' => 1,
        ]);

        $response = $this->getJson(route('get-page-info-by-slug', ['slug' => 'about-us']));

        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Про компанію']);
        $response->assertJsonPath('page.blocks.0.uuid', $block->uuid);
        $this->assertArrayNotHasKey('id', $response->json('page.blocks.0'));
    }

    public function test_get_page_info_by_slug_returns_only_published_blocks_in_sort_order_and_null_for_deleted_page(): void
    {
        $this->travelTo(now()->subYear());
        $page = Page::factory()->create(['title' => 'Статут']);
        Menu::factory()->create(['title' => 'Документи', 'slug' => 'dokumenty', 'page_id' => $page->id]);
        $this->travelBack();
        $second = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Другий', 'publish' => true, 'sort_order' => 2, 'file' => null]);
        $first = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Перший', 'publish' => true, 'sort_order' => 1, 'file' => 'page-blocks/statut.pdf']);
        PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Чернетка', 'publish' => false, 'sort_order' => 0]);

        $response = $this->getJson(route('get-page-info-by-slug', ['slug' => 'dokumenty']));

        $response->assertExactJson([
            'title' => 'Документи',
            'page' => [
                'title' => 'Статут',
                'blocks' => [
                    ['uuid' => $first->uuid, 'title' => 'Перший', 'text' => $first->text, 'filePath' => Storage::url('page-blocks/statut.pdf'), 'published' => $first->created_at->format('d.m.Y H:i')],
                    ['uuid' => $second->uuid, 'title' => 'Другий', 'text' => $second->text, 'filePath' => null, 'published' => $second->created_at->format('d.m.Y H:i')],
                ],
            ],
        ]);

        $page->delete();

        $this->getJson(route('get-page-info-by-slug', ['slug' => 'dokumenty']))
            ->assertExactJson(['title' => 'Документи', 'page' => null]);
    }

    public function test_get_page_info_by_slug_returns_404_if_menu_missing(): void
    {
        $response = $this->getJson(route('get-page-info-by-slug', ['slug' => 'non-existent-page-slug']));

        $response->assertStatus(404);
    }
}
