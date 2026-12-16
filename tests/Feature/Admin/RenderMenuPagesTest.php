<?php

namespace Tests\Feature\Admin;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderMenuPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.menus.index'));

        $response->assertStatus(200);
    }

    public function test_render_create(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.menus.create'));

        $response->assertStatus(200);
    }

    public function test_render_edit(): void
    {
        $menu = Menu::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu->id));

        $response->assertStatus(200);
    }
}
