<?php

namespace Tests\Feature\Admin;

use App\Data\ContactData;
use App\Http\Controllers\Admin\CrudActions;
use App\Models\Contact;
use App\Models\User;
use App\Services\Contact\ContactService;
use App\Services\Contact\ContactServiceInterface;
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
            'redirect_after' => CrudActions::SAVE_AND_CLOSE,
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

    public function test_save_and_new_redirects_to_list_because_contacts_cannot_be_created(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->patch(
            route('admin.contact.update', $contact),
            $this->validPayload(['redirect_after' => 'save-and-new'])
        );

        $response->assertRedirect(route('admin.contact.index'));
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'code_edrpou' => '12345678']);
    }

    public function test_edit_form_has_no_save_and_new_button(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.contact.edit', $contact));

        $response->assertOk();
        $response->assertDontSee('value="save-and-new"', false);
        $response->assertSee('value="save"', false);
    }

    public function test_save_redirects_back_to_edit_form(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin)->patch(
            route('admin.contact.update', $contact),
            $this->validPayload(['redirect_after' => 'save'])
        );

        $response->assertRedirect(route('admin.contact.edit', $contact));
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
            'redirect_after' => CrudActions::SAVE_AND_CLOSE,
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
        $this->assertInstanceOf(ContactData::class, $contacts->first());
        $this->assertSame('33333333', $contacts->first()->code_edrpou);
    }

    public function test_contact_service_is_bound_as_singleton(): void
    {
        $service = app(ContactServiceInterface::class);

        $this->assertInstanceOf(ContactService::class, $service);
        $this->assertSame($service, app(ContactServiceInterface::class));
    }

    public function test_guest_cannot_update_contact(): void
    {
        $contact = Contact::factory()->create(['code_edrpou' => '55555555']);

        $this->patch(route('admin.contact.update', $contact), $this->validPayload())->assertRedirect('/login');

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'code_edrpou' => '55555555']);
    }

    public function test_contact_with_empty_fields_is_shown_and_can_be_filled_in(): void
    {
        $contact = Contact::factory()->create([
            'zip_code' => null, 'address' => null, 'schedule' => null, 'email' => null, 'phone_number' => null, 'head_institution' => null,
        ]);

        $this->getJson(route('get-contact-info'))->assertOk()->assertJsonPath('data.address', null);
        $this->actingAs($this->admin)->get(route('admin.contact.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.contact.edit', $contact))->assertOk();

        $this->actingAs($this->admin)->patch(route('admin.contact.update', $contact), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->getJson(route('get-contact-info'))->assertJsonPath('data.address', 'вул. Шкільна, 1, с. Васловівці');
    }

    public function test_array_instead_of_text_gives_form_error_instead_of_server_error(): void
    {
        $contact = Contact::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.contact.edit', $contact))
            ->followingRedirects()
            ->patch(route('admin.contact.update', $contact), $this->validPayload(['address' => ['x']]))
            ->assertOk()
            ->assertSee('Поле «Адреса» має бути текстом.');
    }
}
