<?php

namespace Tests\Feature\Admin;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderContactPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_render_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.contact.index'));

        $response->assertStatus(200);
    }

    public function test_render_edit(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.contact.edit', $contact->id));

        $response->assertStatus(200);
    }
}
