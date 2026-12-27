<?php

namespace Tests\Feature\Api;

use App\Http\Resources\NewsResource;
use App\Models\Contact;
use App\Models\Feedback;
use App\Models\Image;
use App\Models\Menu;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PhotoGallery;
use App\Services\Page\PageServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_get_menu_keeps_tree_order_of_items(): void
    {
        $first = Menu::factory()->create(['title' => 'Перший', 'slug' => 'pershyi', 'publish' => true]);
        $second = Menu::factory()->create(['title' => 'Другий', 'slug' => 'druhyi', 'publish' => true]);
        Menu::factory()->create(['title' => 'А', 'slug' => 'a-item', 'publish' => true, 'parent_id' => $first->id]);
        $childB = Menu::factory()->create(['title' => 'Б', 'slug' => 'b-item', 'publish' => true, 'parent_id' => $first->id]);

        // Переставляємо пункти в дереві (nestedset): порядок на сайті має йти за деревом, а не за id
        $second->up();
        $childB->refresh()->up();

        $data = $this->getJson(route('get-menu'))->assertOk()->json('data');

        $this->assertSame(['Другий', 'Перший'], array_column($data, 'title'));
        $this->assertSame(['Б', 'А'], array_column($data[1]['children'], 'title'));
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
            'end-date' => now('Europe/Kyiv')->format('Y-m-d'),
        ];

        $responseWithFilter = $this->getJson(route('get.index.news', $filterData));
        $responseWithFilter->assertStatus(200);
        $responseWithFilter->assertJsonFragment(['title' => 'Сьогоднішня новина']);
        $responseWithFilter->assertJsonMissing(['title' => 'Стара новина']);
    }

    public function test_news_list_returns_plain_text_excerpt_and_single_news_full_html(): void
    {
        $html = '<p>Перший&nbsp;абзац &amp; ще</p><p>Другий <strong>абзац</strong></p>'.str_repeat('<p>слово</p>', 200);
        $news = $this->createNewsWithRelations(['slug' => 'z-opysom', 'description' => $html]);

        $excerpt = $this->getJson(route('get.index.news'))->assertOk()->json('data.0.excerpt');

        $this->assertStringStartsWith('Перший абзац & ще Другий абзац слово', $excerpt);
        $this->assertStringNotContainsString('<', $excerpt);
        $this->assertSame(NewsResource::EXCERPT_LENGTH + mb_strlen('...'), mb_strlen($excerpt));

        $this->getJson(route('get.show.news', ['slug' => $news->slug]))
            ->assertOk()
            ->assertJsonPath('data.description', $html);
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

        $this->getJson(route('get.show.news', ['slug' => 'no-such-news']))->assertNotFound();
    }

    public function test_repeated_view_from_same_ip_is_counted_again_only_after_a_day(): void
    {
        $news = $this->createNewsWithRelations(['slug' => 'daily-views', 'views_count' => 0]);

        $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();
        $this->assertSame(1, $news->fresh()->views_count);

        $this->travel(23)->hours();
        $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();
        $this->assertSame(1, $news->fresh()->views_count);

        $this->travel(2)->hours();
        $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();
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

    public function test_get_random_images_returns_ten_distinct_images(): void
    {
        PhotoGallery::factory()->create(['publish' => true])->images()->attach(Image::factory()->count(12)->create());

        $response = $this->getJson(route('get-random-images'));

        $response->assertOk();
        $response->assertJsonCount(10, 'data');
        $response->assertJsonStructure(['data' => ['*' => ['url', 'thumbUrl', 'thumbSmallUrl', 'thumbWidth', 'thumbSmallWidth', 'alt', 'width', 'height']]]);
        $this->assertCount(10, array_unique(array_column($response->json('data'), 'url')));
    }

    public function test_store_contact_feedback_saves_data(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'feedback_submit']),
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

    public function test_store_contact_feedback_requires_all_fields_except_phone(): void
    {
        $this->postJson(route('contact-feedback'), [])
            ->assertStatus(422)
            ->assertOnlyJsonValidationErrors(['name', 'email', 'message', 'captcha']);

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_store_contact_feedback_without_phone_keeps_timestamps(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'feedback_submit']),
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
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.1, 'action' => 'feedback_submit']),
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
                    ['uuid' => $first->uuid, 'title' => 'Перший', 'text' => $first->text, 'filePath' => Storage::disk('public')->url('page-blocks/statut.pdf'), 'published' => $first->created_at->timezone('Europe/Kyiv')->format('d.m.Y H:i')],
                    ['uuid' => $second->uuid, 'title' => 'Другий', 'text' => $second->text, 'filePath' => null, 'published' => $second->created_at->timezone('Europe/Kyiv')->format('d.m.Y H:i')],
                ],
            ],
        ]);

        app(PageServiceInterface::class)->delete($page);

        $this->getJson(route('get-page-info-by-slug', ['slug' => 'dokumenty']))
            ->assertExactJson(['title' => 'Документи', 'page' => null]);
    }

    public function test_get_page_info_by_slug_returns_404_if_menu_missing(): void
    {
        $response = $this->getJson(route('get-page-info-by-slug', ['slug' => 'non-existent-page-slug']));

        $response->assertStatus(404);
    }

    public function test_get_page_info_by_slug_returns_404_for_unpublished_menu(): void
    {
        $page = Page::factory()->create();
        Menu::factory()->create(['slug' => 'chernetka', 'page_id' => $page->id, 'publish' => false]);

        $this->getJson(route('get-page-info-by-slug', ['slug' => 'chernetka']))->assertNotFound();
    }

    public function test_feedback_is_rate_limited_per_ip(): void
    {
        // Без полів: запит відхиляє валідація (422), але ліміт рахує кожну спробу
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('contact-feedback'), [])->assertStatus(422);
        }

        $this->postJson(route('contact-feedback'), [])->assertStatus(429);
    }

    public function test_news_views_are_rate_limited_per_ip(): void
    {
        $news = $this->createNewsWithRelations();

        for ($i = 0; $i < 60; $i++) {
            $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();
        }

        $this->postJson("/api/news/{$news->slug}/views")->assertStatus(429);
    }

    public function test_news_views_do_not_use_up_feedback_limit(): void
    {
        $news = $this->createNewsWithRelations();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();
        }

        $this->postJson(route('contact-feedback'), [])->assertStatus(422);
    }

    public function test_get_contact_info_without_contacts_returns_empty_data(): void
    {
        $this->getJson(route('get-contact-info'))
            ->assertOk()
            ->assertExactJson(['data' => null]);
    }

    public function test_store_contact_feedback_rejects_token_of_another_recaptcha_action(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'login']),
        ]);

        $this->postJson(route('contact-feedback'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Мене цікавить співпраця.',
            'captcha' => 'token-of-other-action',
        ])->assertJsonValidationErrors('captcha');

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_store_contact_feedback_fails_validation_when_recaptcha_is_unreachable(): void
    {
        Http::fake([
            'www.google.com/recaptcha/*' => Http::failedConnection(),
        ]);

        $this->postJson(route('contact-feedback'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Мене цікавить співпраця.',
            'captcha' => 'any-token',
        ])->assertStatus(422)->assertJsonValidationErrors('captcha');
    }

    public function test_visitor_ip_is_taken_from_forwarded_header_only_behind_trusted_proxy(): void
    {
        $news = $this->createNewsWithRelations();
        $url = "/api/news/{$news->slug}/views";

        // Без довірених проксі X-Forwarded-For ігнорується: два «різні» відвідувачі — один IP, один перегляд
        $this->postJson($url, [], ['X-Forwarded-For' => '203.0.113.1']);
        $this->postJson($url, [], ['X-Forwarded-For' => '203.0.113.2']);
        $this->assertSame(1, $news->fresh()->views_count);

        // Запити приходять від проксі 127.0.0.1: тепер IP відвідувача береться із заголовка
        config(['trustedproxy.proxies' => '127.0.0.1']);
        $this->postJson($url, [], ['X-Forwarded-For' => '203.0.113.3']);
        $this->postJson($url, [], ['X-Forwarded-For' => '203.0.113.4']);
        $this->assertSame(3, $news->fresh()->views_count);
    }

    public function test_trusted_proxies_are_read_from_env_and_empty_value_trusts_nobody(): void
    {
        $read = function (string $value): mixed {
            $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = $value;

            return (require config_path('trustedproxy.php'))['proxies'];
        };

        try {
            $this->assertSame('10.0.0.0/8,172.16.0.1', $read('10.0.0.0/8,172.16.0.1'));
            $this->assertNull($read(''));
        } finally {
            unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
        }
    }

    public function test_random_images_skip_photos_of_unpublished_and_deleted_records(): void
    {
        $published = Image::factory()->create();
        $hidden = Image::factory()->count(4)->create();

        News::factory()->create(['publish' => true])->images()->attach($published);
        News::factory()->create(['publish' => false])->images()->attach($hidden[0]);
        $deleted = News::factory()->create(['publish' => true]);
        $deleted->images()->attach($hidden[1]);
        $deleted->delete();
        PhotoGallery::factory()->create(['publish' => false])->images()->attach($hidden[2]);
        // $hidden[3] не прив'язане ні до чого

        $this->getJson(route('get-random-images'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.url', $published->url);
    }

    public function test_news_dates_and_period_filter_use_school_time(): void
    {
        // 22:30 UTC 4 травня — це 01:30 5 травня в Києві
        $this->createNewsWithRelations(['title' => 'Нічна', 'slug' => 'nichna', 'created_at' => '2026-05-04 22:30:00']);

        $this->getJson(route('get.index.news', ['start-date' => '2026-05-05', 'end-date' => '2026-05-05']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.published', '05.05.2026 01:30');

        $this->getJson(route('get.index.news', ['start-date' => '2026-05-04', 'end-date' => '2026-05-04']))
            ->assertJsonCount(0, 'data');
    }

    public function test_news_excerpt_does_not_add_spaces_inside_words_and_before_punctuation(): void
    {
        $this->createNewsWithRelations(['description' => '<p><b>Завтра</b>, 5 травня, <a href="#">збори</a>.</p><p>П<b>р</b>ивіт<br>усім</p>']);

        $this->getJson(route('get.index.news'))
            ->assertJsonPath('data.0.excerpt', 'Завтра, 5 травня, збори. Привіт усім');
    }

    public function test_news_created_at_the_same_time_do_not_repeat_or_disappear_between_pages(): void
    {
        $this->freezeTime();
        $ids = News::factory()->count(12)->create(['publish' => true])->pluck('slug')->reverse()->values()->all();

        $slugs = collect([1, 2])
            ->flatMap(fn (int $page) => $this->getJson(route('get.index.news', ['page' => $page]))->json('data.*.slug'))
            ->all();

        $this->assertSame($ids, $slugs);
    }

    public function test_visitor_ip_is_not_stored_in_cache_and_expired_rows_are_pruned(): void
    {
        config(['cache.default' => 'database']);
        $news = $this->createNewsWithRelations(['slug' => 'private-views', 'views_count' => 0]);

        $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();

        $viewRows = fn () => DB::table('cache')->where('key', 'like', '%viewed_news%');
        $this->assertSame(1, $viewRows()->count());
        $this->assertStringNotContainsString('127.0.0.1', $viewRows()->value('key'));

        $this->artisan('cache:prune-expired')->assertSuccessful();
        $this->assertSame(1, $viewRows()->count());

        $this->travel(25)->hours();
        $this->artisan('cache:prune-expired')->assertSuccessful();
        $this->assertSame(0, $viewRows()->count());
    }
}
