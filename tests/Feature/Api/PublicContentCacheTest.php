<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use App\Models\Feedback;
use App\Models\Image;
use App\Models\Menu;
use App\Models\News;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PhotoGallery;
use App\Models\User;
use App\Services\Cache\PublicContentCacheInterface;
use App\Services\News\NewsServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicContentCacheTest extends TestCase
{
    use RefreshDatabase;

    private string $cachePath;

    protected function setUp(): void
    {
        parent::setUp();

        // Не array: він не серіалізує дані, тож не показав би, що з кешу щось не відновлюється. Тека своя в кожного
        // тесту, бо тести йдуть паралельно
        $this->cachePath = storage_path('framework/testing/cache-'.Str::random(12));
        config(['cache.default' => 'file', 'cache.stores.file.path' => $this->cachePath, 'cache.stores.file.lock_path' => $this->cachePath]);
        Cache::purge('file');

        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->cachePath);

        parent::tearDown();
    }

    /**
     * Запити до бази під час відкриття адреси API.
     *
     * @return list<string>
     */
    private function queriesOf(string $url): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }

    public function test_second_response_is_the_same_and_does_not_read_content_from_database(): void
    {
        $image = Image::factory()->create();
        $news = News::factory()->create(['publish' => true]);
        $news->images()->attach($image);
        $page = Page::factory()->create();
        PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Блок', 'publish' => true]);
        $parent = Menu::factory()->create(['publish' => true]);
        $menu = Menu::factory()->create(['publish' => true, 'page_id' => $page->id]);
        $menu->appendToNode($parent)->save();
        Contact::factory()->create();

        foreach (['main_slider', 'page_gallery'] as $key) {
            PhotoGallery::factory()->create(['key' => $key, 'publish' => true])->images()->attach($image);
        }

        // Другим числом — скільки запитів лишається: новинам потрібен один, по перегляди
        $urls = [
            [route('get-menu'), 0],
            [route('get-page-info-by-slug', ['slug' => $menu->slug]), 0],
            [route('get-main-gallery'), 0],
            [route('get-page-gallery'), 0],
            [route('get-contact-info'), 0],
            [route('get.index.news'), 1],
            [route('get.show.news', ['slug' => $news->slug]), 1],
        ];

        foreach ($urls as [$url, $queries]) {
            $first = $this->getJson($url)->assertOk()->json();

            $this->assertCount($queries, $this->queriesOf($url), $url);
            $this->assertSame($first, $this->getJson($url)->json(), $url);
        }
    }

    public function test_changes_in_admin_are_shown_at_once(): void
    {
        $page = Page::factory()->create();
        $menu = Menu::factory()->create(['title' => 'Статут', 'publish' => true, 'page_id' => $page->id]);
        $pageUrl = route('get-page-info-by-slug', ['slug' => $menu->slug]);
        $gallery = PhotoGallery::factory()->create(['key' => 'main_slider', 'publish' => true]);
        $contact = Contact::factory()->create();

        $this->getJson(route('get-menu'))->assertJsonFragment(['title' => 'Статут']);
        $this->patch(route('admin.menus.update', $menu), ['title' => 'Положення', 'slug' => $menu->slug, 'page_id' => $page->id, 'publish' => '1'])
            ->assertSessionHasNoErrors();
        $this->getJson(route('get-menu'))->assertJsonFragment(['title' => 'Положення']);

        $this->getJson($pageUrl)->assertJsonCount(0, 'page.blocks');
        $this->patch(route('admin.page.update', $page), ['title' => 'Сторінка', 'blocks' => [['title' => 'Новий блок', 'publish' => '1']]])
            ->assertSessionHasNoErrors();
        $this->getJson($pageUrl)->assertJsonPath('page.blocks.0.title', 'Новий блок');

        $this->delete(route('admin.page.destroy', $page));
        $this->getJson($pageUrl)->assertJsonPath('page', null);
        $this->patch(route('admin.page.restore', $page));
        $this->getJson($pageUrl)->assertJsonPath('page.title', 'Сторінка');

        $this->getJson(route('get-main-gallery'))->assertOk();
        $this->postJson(route('admin.gallery.publish', $gallery), ['publish' => false])->assertNoContent();
        $this->getJson(route('get-main-gallery'))->assertNotFound();

        $this->getJson(route('get-contact-info'))->assertOk();
        $this->patch(route('admin.contact.update', $contact), [
            ...$contact->only(['code_edrpou', 'zip_code', 'address', 'schedule', 'email', 'head_institution']),
            'code_edrpou' => '12345678',
            'zip_code' => '45000',
            'phone_number' => '+380501234567',
            'schedule' => 'Пн–Сб',
        ])->assertSessionHasNoErrors();
        $this->getJson(route('get-contact-info'))->assertJsonFragment(['schedule' => 'Пн–Сб']);
    }

    public function test_news_list_shows_new_news_and_keeps_pagination(): void
    {
        News::factory()->count(11)->create(['publish' => true]);
        $url = route('get.index.news', ['page' => 2]);

        $first = $this->getJson($url)->assertJsonCount(1, 'data')->json();
        $this->assertSame($first, $this->getJson($url)->json());

        $this->post(route('admin.news.store'), ['title' => 'Свято школи', 'description' => 'Опис', 'publish' => '1'])
            ->assertSessionHasNoErrors();

        $this->getJson($url)->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 12);
        $this->getJson(route('get.index.news', ['page' => 99]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_views_grow_while_news_is_cached(): void
    {
        $news = News::factory()->create(['publish' => true, 'views_count' => 5]);
        $service = app(NewsServiceInterface::class);
        $service->getPublishedBySlug($news->slug);
        $service->getPublishedPage(null, null);

        $this->postJson("/api/news/{$news->slug}/views")->assertNoContent();

        $this->assertSame(6, $service->getPublishedBySlug($news->slug)->views_count);
        $this->assertSame(6, $service->getPublishedPage(null, null)->first()->views_count);
        $this->assertNotContains(
            true,
            array_map(fn (string $query): bool => str_contains($query, 'description'), $this->queriesOf(route('get.show.news', ['slug' => $news->slug]))),
        );
    }

    public function test_feedback_and_rolled_back_change_do_not_flush_cache(): void
    {
        $menu = Menu::factory()->create(['publish' => true]);
        $feedback = Feedback::query()->create(['name' => 'Олена', 'email' => 'olena@example.com', 'message' => 'Вітаю']);
        $this->getJson(route('get-menu'))->assertOk();

        $this->delete(route('admin.feedback.destroy', $feedback));

        DB::beginTransaction();
        $this->postJson(route('admin.menus.publish', $menu), ['publish' => false])->assertNoContent();
        DB::rollBack();

        $this->assertSame([], $this->queriesOf(route('get-menu')));
    }

    public function test_command_flushes_content_but_keeps_counted_views(): void
    {
        $news = News::factory()->create(['publish' => true, 'views_count' => 0]);
        $this->postJson("/api/news/{$news->slug}/views");
        $this->getJson(route('get-menu'));

        $this->artisan('content-cache:flush')->assertSuccessful();

        $this->assertNotSame([], $this->queriesOf(route('get-menu')));
        $this->postJson("/api/news/{$news->slug}/views");
        $this->assertSame(1, $news->fresh()->views_count);
    }

    public function test_changes_do_not_leave_old_rows_in_cache_table(): void
    {
        config(['cache.default' => 'database']);
        $cache = app(PublicContentCacheInterface::class);
        $value = 0;

        for ($change = 1; $change <= 3; $change++) {
            $value = $change;
            $cache->flush();

            $this->assertSame([$change], $cache->remember('menu', function () use (&$value): array {
                return [$value];
            }));
        }

        // Рядок меню й рядок версії
        $this->assertSame(2, DB::table('cache')->count());
    }

    public function test_cached_value_is_read_from_database_store_with_one_query(): void
    {
        config(['cache.default' => 'database']);
        $cache = app(PublicContentCacheInterface::class);
        $load = fn (): array => ['Меню'];
        $cache->remember('menu', $load);

        DB::enableQueryLog();
        $this->assertSame(['Меню'], $cache->remember('menu', $load));
        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_page_with_large_legacy_images_is_shown_without_cache(): void
    {
        config(['cache.default' => 'database']);
        $page = Page::factory()->create();
        $menu = Menu::factory()->create(['publish' => true, 'page_id' => $page->id]);
        $url = route('get-page-info-by-slug', ['slug' => $menu->slug]);
        $block = PageBlock::factory()->create(['page_id' => $page->id, 'publish' => true, 'text' => '<p>Статут</p>']);

        $this->getJson($url)->assertOk();
        // Рядок сторінки й рядок версії
        $this->assertSame(2, DB::table('cache')->count());

        // Фото base64, збережене до заборони: разом із ним сторінка могла б не вміститися в колонку кешу в MySQL
        $text = '<img src="data:image/jpeg;base64,'.str_repeat('A', 1024 * 1024).'">';
        $block->update(['text' => $text]);
        DB::table('cache')->delete();

        for ($visit = 1; $visit <= 2; $visit++) {
            $this->assertTrue($this->getJson($url)->assertOk()->json('page.blocks.0.text') === $text, 'Текст блоку змінився');
        }

        $this->assertSame(1, DB::table('cache')->count());
    }

    public function test_only_exact_slug_is_cached(): void
    {
        config(['cache.default' => 'database']);
        $cache = app(PublicContentCacheInterface::class);
        $cache->flush();
        $loads = 0;
        // MySQL знаходить запис і за іншим регістром слага
        $load = function () use (&$loads): array {
            $loads++;

            return ['slug' => 'sviato', 'title' => 'Свято'];
        };

        foreach (['Sviato', 'SVIATO', 'sviato '] as $variant) {
            $this->assertSame('Свято', $cache->rememberBySlug('news', $variant, $load)['title']);
        }

        $this->assertSame(3, $loads);
        $this->assertSame(1, DB::table('cache')->count());

        $cache->rememberBySlug('news', 'sviato', $load);
        $cache->rememberBySlug('news', 'sviato', $load);

        $this->assertSame(4, $loads);
        $this->assertSame(2, DB::table('cache')->count());
    }

    public function test_key_fits_database_store_with_the_longest_slug(): void
    {
        config(['cache.default' => 'database']);

        app(PublicContentCacheInterface::class)->remember('news:'.str_repeat('я', 255), fn (): array => ['x']);

        $this->assertLessThanOrEqual(255, DB::table('cache')->pluck('key')->map(fn (string $key): int => mb_strlen($key))->max());
    }
}
