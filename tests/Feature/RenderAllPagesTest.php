<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Публічні сторінки рендерить Vue: Laravel на будь-яку адресу віддає оболонку SPA (welcome), а дані сторінки
 * приходять з API і перевіряються в PublicApiControllerTest. Тут перевіряється лише сама оболонка.
 */
class RenderAllPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_addresses_are_served_by_spa_shell(): void
    {
        News::factory()->create(['slug' => 'published-news', 'publish' => true]);
        Menu::factory()->create(['slug' => 'about', 'publish' => true]);

        foreach (['/', '/news', '/news/published-news', '/gallery', '/contacts', '/page/about'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertViewIs('welcome')
                ->assertSee('<div id="app"></div>', false);
        }
    }

    public function test_unknown_address_gets_spa_shell_with_404_status(): void
    {
        News::factory()->create(['slug' => 'draft-news', 'publish' => false]);
        Menu::factory()->create(['slug' => 'hidden', 'publish' => false]);

        // Невідома адреса, а також slug, якого немає або який не опубліковано
        foreach (['/no-such-page', '/news/any-slug/extra', '/page', '/news/no-such', '/news/draft-news', '/page/no-such', '/page/hidden'] as $path) {
            $this->get($path)
                ->assertNotFound()
                ->assertViewIs('welcome')
                ->assertSee('<div id="app"></div>', false);
        }
    }

    public function test_spa_shell_does_not_swallow_api_routes(): void
    {
        $news = News::factory()->create(['slug' => 'some-news', 'publish' => true]);

        $this->get("/news/{$news->slug}")->assertOk()->assertViewIs('welcome');

        $this->getJson(route('get.show.news', ['slug' => $news->slug]))->assertOk()->assertJsonPath('data.slug', 'some-news');
    }

    public function test_unknown_api_address_gets_json_404_instead_of_spa_shell(): void
    {
        // Навіть без заголовка Accept: application/json
        $this->get('/api/no-such-endpoint')
            ->assertNotFound()
            ->assertJsonPath('message', 'Not Found.');
    }
}
