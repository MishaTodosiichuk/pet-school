<?php

namespace Tests\Feature\Admin;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'code_edrpou' => '12345678',
            'zip_code' => '60000',
            'address' => 'вул. Шкільна, 1, с. Васловівці',
            'schedule' => 'Пн-Пт: 08:00 - 17:00',
            'email' => 'school@example.com',
            'phone_number' => '+380990000000',
            'head_institution' => 'Директор Тестовий',
            'redirect_after' => 'save_and_close',
        ], $overrides);
    }

    public function test_contact_can_be_updated(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.contact.update', $contact), $this->validPayload());

        $response->assertRedirect(route('admin.contact.index'));
        $response->assertSessionHas('success', 'Контакти успішно оновлено!');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'code_edrpou' => '12345678',
            'address' => 'вул. Шкільна, 1, с. Васловівці',
            'email' => 'school@example.com',
        ]);
    }

    public function test_contact_can_keep_its_own_edrpou_code(): void
    {
        $contact = Contact::factory()->create(['code_edrpou' => '87654321']);

        $response = $this->actingAs($this->admin)->patch(
            route('admin.contact.update', $contact),
            $this->validPayload(['code_edrpou' => '87654321', 'zip_code' => '61000'])
        );

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'code_edrpou' => '87654321',
            'zip_code' => '61000',
        ]);
    }

    public function test_contact_cannot_take_edrpou_code_of_another_contact(): void
    {
        Contact::factory()->create(['code_edrpou' => '11111111']);
        $contact = Contact::factory()->create(['code_edrpou' => '22222222']);

        $response = $this->actingAs($this->admin)->patch(
            route('admin.contact.update', $contact),
            $this->validPayload(['code_edrpou' => '11111111'])
        );

        $response->assertSessionHasErrors('code_edrpou');
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'code_edrpou' => '22222222']);
    }

    public function test_contact_update_requires_fields(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.contact.update', $contact), [
            'redirect_after' => 'save_and_close',
        ]);

        $response->assertSessionHasErrors([
            'code_edrpou', 'zip_code', 'address', 'schedule', 'email', 'phone_number', 'head_institution',
        ]);
    }

    public function test_index_can_search_contacts(): void
    {
        Contact::factory()->create(['code_edrpou' => '33333333']);
        Contact::factory()->create(['code_edrpou' => '44444444']);

        $response = $this->actingAs($this->admin)->get(route('admin.contact.index', ['query' => '33333333']));

        $response->assertOk();
        $contacts = $response->viewData('contacts');
        $this->assertCount(1, $contacts);
        $this->assertSame('33333333', $contacts->first()->code_edrpou);
    }

    public function test_guest_cannot_update_contact(): void
    {
        $contact = Contact::factory()->create(['code_edrpou' => '55555555']);

        $this->patch(route('admin.contact.update', $contact), $this->validPayload())->assertRedirect('/login');

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'code_edrpou' => '55555555']);
    }
}
