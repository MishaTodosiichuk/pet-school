<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderPageInfoPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.page.index'));

        $response->assertStatus(200);
    }

    public function test_render_create(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.page.create'));

        $response->assertStatus(200);
    }

    public function test_render_edit(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.page.edit', $page->id));

        $response->assertStatus(200);
    }
}
