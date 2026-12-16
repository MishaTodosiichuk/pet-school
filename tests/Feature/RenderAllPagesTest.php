<?php

namespace Tests\Feature;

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
        foreach (['/', '/news', '/news/any-slug', '/gallery', '/contacts', '/page/any-slug'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertViewIs('welcome')
                ->assertSee('<body id="app">', false);
        }
    }

    public function test_unknown_address_gets_spa_shell_with_404_status(): void
    {
        foreach (['/no-such-page', '/news/any-slug/extra', '/page'] as $path) {
            $this->get($path)
                ->assertNotFound()
                ->assertViewIs('welcome')
                ->assertSee('<body id="app">', false);
        }
    }

    public function test_spa_shell_does_not_swallow_api_routes(): void
    {
        $news = News::factory()->create(['slug' => 'draft-news', 'publish' => false]);

        $this->get("/news/{$news->slug}")->assertOk()->assertViewIs('welcome');

        $this->getJson(route('get.show.news', ['slug' => $news->slug]))->assertNotFound();
    }
}
