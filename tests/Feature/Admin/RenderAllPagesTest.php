<?php

namespace Tests\Feature\Admin;

use App\Models\Contact;
use App\Models\Feedback;
use App\Models\Menu;
use App\Models\News;
use App\Models\Page;
use App\Models\PhotoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderAllPagesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_home(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin');

        $response->assertStatus(200);
    }

    public function test_browser_tab_shows_title_of_current_page(): void
    {
        $this->actingAs($this->admin);

        foreach (['admin.home' => 'Головна', 'admin.news.index' => 'Новини', 'admin.feedback.index' => 'Зворотний звʼязок'] as $route => $title) {
            $this->get(route($route))->assertSee("<title>{$title} | ".config('app.name').'</title>', false);
        }
    }

    public function test_every_section_explains_how_it_works(): void
    {
        $contact = Contact::factory()->create();
        $feedback = Feedback::query()->create(['name' => 'Олена', 'email' => 'olena@example.com', 'message' => 'Вітаю']);

        $urls = [
            route('admin.home'),
            ...array_map(fn (string $module) => route("admin.{$module}.index"), ['menus', 'news', 'gallery', 'contact', 'feedback', 'page']),
            ...array_map(fn (string $module) => route("admin.{$module}.create"), ['menus', 'news', 'gallery', 'page']),
            route('admin.menus.edit', Menu::factory()->create()),
            route('admin.news.edit', News::factory()->create()),
            route('admin.gallery.edit', PhotoGallery::factory()->create()),
            route('admin.page.edit', Page::factory()->create()),
            route('admin.contact.edit', $contact),
            route('admin.feedback.show', $feedback),
        ];

        foreach ($urls as $url) {
            $content = $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Як це працює')->getContent();

            // Позначка жирного тексту не має потрапити на екран
            $this->assertStringNotContainsString('**', strip_tags($content), $url);

            // Кожне посилання поля на підказку веде до наявного елемента
            preg_match_all('/aria-describedby="([^"]+)"/', $content, $matches);

            foreach ($matches[1] as $id) {
                $this->assertStringContainsString("id=\"{$id}\"", $content, $url);
            }
        }

        $this->get(route('admin.page.create'))
            ->assertSee('aria-describedby="blocks_0_text-hint"', false)
            ->assertSee('у блоці може бути <strong>лише один файл</strong>', false);
    }

    public function test_home_shows_section_tiles_instead_of_demo_content(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.home'));

        $response->assertOk();
        $response->assertSee(route('admin.news.index'), false);
        $response->assertSee(route('admin.feedback.index'), false);
        $response->assertSee('Новини');
        $response->assertDontSee('New Orders');
        $response->assertDontSee('Brad Diesel');
        $response->assertSee('css/admin.css', false);
        $response->assertSee('js/admin.js', false);
    }
}
