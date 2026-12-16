<?php

namespace Tests\Feature\Admin;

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
