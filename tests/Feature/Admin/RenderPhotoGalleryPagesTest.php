<?php

namespace Tests\Feature\Admin;

use App\Models\PhotoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderPhotoGalleryPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.gallery.index'));

        $response->assertStatus(200);
    }

    public function test_render_create(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.gallery.create'));

        $response->assertStatus(200);
    }

    public function test_render_edit(): void
    {
        $gallery = PhotoGallery::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.gallery.edit', $gallery->id));

        $response->assertStatus(200);
    }
}
