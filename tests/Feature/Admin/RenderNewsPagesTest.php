<?php

namespace Tests\Feature\Admin;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderNewsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.news.index'));

        $response->assertStatus(200);
    }

    public function test_render_create(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.news.create'));

        $response->assertStatus(200);
    }

    public function test_render_edit(): void
    {
        $news = News::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.news.edit', $news->id));

        $response->assertStatus(200);
    }
}
