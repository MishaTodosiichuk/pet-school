<?php

namespace Tests\Feature\Admin;

use App\Data\MenuData;
use App\Enums\FormAction;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\Menu\MenuService;
use App\Services\Menu\MenuServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_page_is_displayed(): void
    {
        Menu::factory()->create([
            'title' => 'Головне меню',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.menus.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.menu.index');
        $response->assertViewHas(['menus', 'tableConfig', 'breadcrumbs']);
    }

    public function test_index_lists_menus_as_data_objects(): void
    {
        Menu::factory()->create();

        $menus = $this->actingAs($this->admin)->get(route('admin.menus.index'))->viewData('menus');

        $this->assertInstanceOf(MenuData::class, $menus->first());
    }

    public function test_index_lists_menus_as_tree_with_children_under_their_parent(): void
    {
        $first = Menu::factory()->create(['title' => 'Перший']);
        $second = Menu::factory()->create(['title' => 'Другий']);
        $child = Menu::factory()->create(['title' => 'Дочірній першого', 'parent_id' => $first->id]);

        $menus = $this->actingAs($this->admin)->get(route('admin.menus.index'))->viewData('menus');

        $this->assertSame([$first->id, $child->id, $second->id], collect($menus->items())->pluck('id')->all());
    }

    public function test_menu_service_is_bound_as_singleton(): void
    {
        $service = app(MenuServiceInterface::class);

        $this->assertInstanceOf(MenuService::class, $service);
        $this->assertSame($service, app(MenuServiceInterface::class));
    }

    public function test_create_form_has_publish_switch_off_and_top_level_menus_as_parents(): void
    {
        $root = Menu::factory()->create(['title' => 'Корінь']);
        Menu::factory()->create(['title' => 'Дочірній', 'parent_id' => $root->id]);
        $page = Page::create(['title' => 'Статут']);

        $fields = $this->actingAs($this->admin)->get(route('admin.menus.create'))->viewData('formConfig')['fields'];

        $this->assertNull($fields['publish']['value']);
        $this->assertSame(
            ["{$root->id} | Корінь"],
            $fields['parent_id']['options']->pluck('display_name')->all()
        );
        $this->assertSame(["{$page->id} | Статут"], $fields['page_id']['options']->pluck('display_name')->all());
    }

    public function test_edit_form_excludes_menu_itself_from_parents_and_links_its_page(): void
    {
        $page = Page::create(['title' => 'Статут']);
        $other = Menu::factory()->create(['title' => 'Інший']);
        $menu = Menu::factory()->create(['title' => 'Поточний', 'page_id' => $page->id, 'parent_id' => $other->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu));

        $fields = $response->viewData('formConfig')['fields'];
        $this->assertSame([$other->id], $fields['parent_id']['options']->pluck('id')->all());
        $this->assertSame($other->id, $fields['parent_id']['value']);
        $this->assertSame($page->id, $fields['page_id']['value']);
        $this->assertSame(route('admin.page.edit', $page->id), $response->viewData('redirect')['link']);
        $response->assertSee('Перейти на інформаційну сторінку');
    }

    public function test_edit_form_has_no_page_link_when_linked_page_is_deleted(): void
    {
        $page = Page::create(['title' => 'Видалена сторінка']);
        $menu = Menu::factory()->create(['page_id' => $page->id]);
        $page->delete();

        $response = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu));

        $this->assertSame([], $response->viewData('redirect'));
        $response->assertDontSee('Перейти на інформаційну сторінку');
    }

    public function test_create_page_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.menus.create'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.menu.create');
        $response->assertViewHas(['breadcrumbs', 'formConfig']);
    }

    public function test_edit_page_is_displayed(): void
    {
        $page = Page::create(['title' => 'Якась сторінка']);
        $menu = Menu::factory()->create([
            'title' => 'Пункт меню',
            'page_id' => $page->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu->id));

        $response->assertOk();
        $response->assertViewIs('admin.pages.menu.edit');
        $response->assertViewHas(['menu', 'breadcrumbs', 'formConfig']);
    }

    public function test_menu_can_be_created_with_existing_page(): void
    {
        $page = Page::create(['title' => 'Офіційні документи закладу']);

        $response = $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Статут та ліцензії',
            'slug' => '',
            'parent_id' => null,
            'page_id' => $page->id,
            'publish' => true,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $this->assertDatabaseHas('menus', [
            'title' => 'Статут та ліцензії',
            'slug' => 'statut-ta-licenziyi',
            'page_id' => $page->id,
            'publish' => true,
        ]);

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'Офіційні документи закладу',
        ]);
    }

    public function test_menu_can_be_created_as_child(): void
    {
        $parentMenu = Menu::factory()->create([
            'title' => 'Освітній процес',
            'slug' => 'osvitniy-proces',
        ]);

        $page = Page::create(['title' => 'Розклад занять']);

        $response = $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Розклад',
            'slug' => '',
            'parent_id' => $parentMenu->id,
            'page_id' => $page->id,
            'publish' => true,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $this->assertDatabaseHas('menus', [
            'title' => 'Розклад',
            'parent_id' => $parentMenu->id,
            'page_id' => $page->id,
        ]);
    }

    public function test_menu_can_be_created_without_page(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Тільки Категорія',
            'slug' => '',
            'parent_id' => null,
            'page_id' => null,
            'publish' => true,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $this->assertDatabaseHas('menus', [
            'title' => 'Тільки Категорія',
            'page_id' => null,
        ]);
    }

    public function test_menu_can_be_updated_without_changing_page(): void
    {
        $page = Page::create(['title' => 'Контентна сторінка']);
        $menu = Menu::factory()->create([
            'title' => 'Стара назва меню',
            'slug' => 'stara-nazva-menyu',
            'publish' => true,
            'page_id' => $page->id,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu->id), [
            'title' => 'Нова назва меню',
            'slug' => 'nova-nazva-menyu',
            'parent_id' => null,
            'page_id' => $page->id,
            'publish' => false,
            'redirect_after' => FormAction::SaveAndClose->value,
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'title' => 'Нова назва меню',
            'slug' => 'nova-nazva-menyu',
            'publish' => false,
        ]);

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'Контентна сторінка',
        ]);
    }

    public function test_menu_can_be_deleted(): void
    {
        $menu = Menu::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('admin.menus.destroy', $menu));

        $response->assertRedirect(route('admin.menus.index'));

        $this->assertSoftDeleted('menus', [
            'id' => $menu->id,
        ]);
    }

    public function test_publish_can_be_updated(): void
    {
        $menu = Menu::factory()->create([
            'publish' => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.menus.publish', $menu), [
            'publish' => true,
        ]);

        $response->assertNoContent();

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'publish' => true,
        ]);
    }

    public function test_index_can_search_menus(): void
    {
        Menu::factory()->create([
            'title' => 'Header menu',
        ]);

        Menu::factory()->create([
            'title' => 'Footer menu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.menus.index', [
            'query' => 'Header',
        ]));

        $response->assertOk();

        $menus = $response->viewData('menus');

        $this->assertCount(1, $menus);
        $this->assertSame('Header menu', $menus->first()->title);
    }

    public function test_menu_store_validation_fails_without_title(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => '',
            'slug' => '',
            'parent_id' => null,
            'publish' => true,
        ]);

        $response->assertSessionHasErrors(['title']);
        $this->assertDatabaseCount('menus', 0);
    }

    public function test_menu_update_validation_fails_without_title(): void
    {
        $menu = Menu::factory()->create(['title' => 'Існуюче меню']);

        $response = $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu->id), [
            'title' => '',
            'slug' => 'isnyuche-menyu',
            'parent_id' => null,
            'publish' => true,
        ]);

        $response->assertSessionHasErrors(['title']);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'title' => 'Існуюче меню',
        ]);
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $response = $this->get(route('admin.menus.index'));

        $response->assertRedirect('/login');
    }

    public function test_slug_generated_from_title_is_unique(): void
    {
        Menu::factory()->create(['title' => 'Документи', 'slug' => 'dokumenti']);

        $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Документи',
            'slug' => '',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertRedirect(route('admin.menus.index'));

        $this->assertDatabaseHas('menus', ['title' => 'Документи', 'slug' => 'dokumenti-2']);
    }

    public function test_menu_with_children_cannot_become_child(): void
    {
        $root = Menu::factory()->create(['title' => 'Корінь']);
        $child = Menu::factory()->create(['title' => 'Дочірній', 'parent_id' => $root->id]);
        $other = Menu::factory()->create(['title' => 'Інший']);

        // Сам пункт, його дочірній і навіть інший пункт верхнього рівня: дочірні опинилися б на третьому рівні
        foreach ([$root->id, $child->id, $other->id] as $parentId) {
            $this->actingAs($this->admin)->patch(route('admin.menus.update', $root), [
                'title' => 'Корінь',
                'slug' => $root->slug,
                'parent_id' => $parentId,
                'redirect_after' => FormAction::SaveAndClose->value,
            ])->assertSessionHasErrors('parent_id');
        }

        $this->assertNull($root->fresh()->parent_id);

        $fields = $this->actingAs($this->admin)->get(route('admin.menus.edit', $root))->viewData('formConfig')['fields'];
        $this->assertSame([], $fields['parent_id']['options']->all());
    }

    public function test_menu_cannot_be_linked_to_deleted_parent_or_page(): void
    {
        $parent = Menu::factory()->create(['title' => 'Видалений батько']);
        $page = Page::create(['title' => 'Видалена сторінка']);
        $parent->delete();
        $page->delete();

        $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Новий',
            'parent_id' => $parent->id,
            'page_id' => $page->id,
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['parent_id', 'page_id']);

        $menu = Menu::factory()->create(['title' => 'Поточний']);

        $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu), [
            'title' => 'Поточний',
            'slug' => $menu->slug,
            'parent_id' => $parent->id,
            'page_id' => $page->id,
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['parent_id', 'page_id']);

        $this->assertDatabaseMissing('menus', ['title' => 'Новий']);
        $this->assertNull($menu->fresh()->page_id);
    }

    public function test_menu_cannot_become_child_of_itself_or_of_second_level_menu(): void
    {
        $root = Menu::factory()->create(['title' => 'Корінь']);
        $child = Menu::factory()->create(['title' => 'Дочірній', 'parent_id' => $root->id]);
        $menu = Menu::factory()->create(['title' => 'Поточний']);

        foreach ([$menu->id, $child->id] as $parentId) {
            $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu), [
                'title' => 'Поточний',
                'slug' => $menu->slug,
                'parent_id' => $parentId,
                'redirect_after' => FormAction::SaveAndClose->value,
            ])->assertSessionHasErrors('parent_id');
        }

        $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Новий',
            'parent_id' => $child->id,
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['parent_id' => 'Батьком може бути лише пункт меню верхнього рівня.']);

        $this->assertNull($menu->fresh()->parent_id);
        $this->assertDatabaseMissing('menus', ['title' => 'Новий']);
    }

    public function test_deeper_legacy_menu_keeps_its_parent_in_form_and_is_not_moved_to_root_silently(): void
    {
        // Дерево, збережене до обмеження двома рівнями: корінь → другий рівень (з дочірнім) → третій рівень
        $root = Menu::factory()->create(['title' => 'Корінь']);
        $second = Menu::factory()->create(['title' => 'Другий рівень', 'parent_id' => $root->id]);
        $third = Menu::factory()->create(['title' => 'Третій рівень', 'parent_id' => $second->id]);

        foreach ([$third, $second] as $menu) {
            $fields = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu))->viewData('formConfig')['fields'];
            $option = $fields['parent_id']['options']->first();
            $this->assertSame($menu->parent_id, $option->id);
            $this->assertStringContainsString('недоступний', $option->display_name);
            $this->assertSame($menu->parent_id, $fields['parent_id']['value']);
        }

        // Форма надсилає поточного батька — валідація відхиляє його, а не переносить пункт у корінь
        foreach ([$third, $second] as $menu) {
            $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu), [
                'title' => $menu->title,
                'slug' => $menu->slug,
                'parent_id' => $menu->parent_id,
                'redirect_after' => FormAction::SaveAndClose->value,
            ])->assertSessionHasErrors('parent_id');
        }

        $this->assertSame($second->id, $third->fresh()->parent_id);
        $this->assertSame($root->id, $second->fresh()->parent_id);
    }

    public function test_menu_with_children_only_in_trash_can_become_child(): void
    {
        $root = Menu::factory()->create(['title' => 'Корінь']);
        $child = Menu::factory()->create(['title' => 'Дочірній', 'parent_id' => $root->id]);
        $other = Menu::factory()->create(['title' => 'Інший']);
        $child->delete();

        $this->actingAs($this->admin)->patch(route('admin.menus.update', $root), [
            'title' => 'Корінь',
            'slug' => $root->slug,
            'parent_id' => $other->id,
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame($other->id, $root->fresh()->parent_id);

        // Відновлений дочірній пункт опинився б на третьому рівні, якого сайт не показує
        $this->actingAs($this->admin)->from(route('admin.menus.index', ['trashed' => 1]))
            ->patch(route('admin.menus.restore', $child))
            ->assertRedirect(route('admin.menus.index', ['trashed' => 1]))
            ->assertSessionHasErrors('restore');

        $this->assertSoftDeleted($child);
        $this->actingAs($this->admin)->from(route('admin.menus.index', ['trashed' => 1]))
            ->followingRedirects()
            ->patch(route('admin.menus.restore', $child))
            ->assertSee('Батьківський пункт видалено або він уже не верхнього рівня.');
    }

    public function test_deleted_menu_is_listed_separately_and_restored_with_its_children(): void
    {
        $root = Menu::factory()->create(['title' => 'Корінь']);
        $child = Menu::factory()->create(['title' => 'Дочірній', 'parent_id' => $root->id]);
        $kept = Menu::factory()->create(['title' => 'Живий']);

        $this->actingAs($this->admin)->delete(route('admin.menus.destroy', $root));

        $active = $this->actingAs($this->admin)->get(route('admin.menus.index'));
        $this->assertSame([$kept->id], collect($active->viewData('menus')->items())->pluck('id')->all());
        $active->assertSee('Разом із ним видаляться його дочірні пункти.');

        $trashed = $this->actingAs($this->admin)->get(route('admin.menus.index', ['trashed' => 1]));
        $this->assertSame([$root->id, $child->id], collect($trashed->viewData('menus')->items())->pluck('id')->all());

        // Дочірній без батька не відновлюється: на сайті він не з'явився б
        $this->actingAs($this->admin)->patch(route('admin.menus.restore', $child))->assertSessionHasErrors('restore');
        $this->assertSoftDeleted($child);

        $this->actingAs($this->admin)->patch(route('admin.menus.restore', $root))
            ->assertRedirect(route('admin.menus.index'))
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted($root);
        $this->assertNotSoftDeleted($child);
        $this->assertSame($root->id, $child->fresh()->parent_id);
        $this->assertFalse(Menu::isBroken());
    }

    public function test_slug_taken_by_concurrent_save_gives_form_error_instead_of_server_error(): void
    {
        // Інший запит займає slug між перевіркою й записом
        Menu::creating(function (Menu $menu): void {
            if ($menu->title === 'Документи') {
                Menu::factory()->create(['title' => 'Суперник', 'slug' => $menu->slug]);
            }
        });

        $this->actingAs($this->admin)->post(route('admin.menus.store'), [
            'title' => 'Документи',
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors('slug');

        $this->assertDatabaseMissing('menus', ['title' => 'Документи']);
    }

    public function test_edit_form_keeps_deleted_page_so_link_is_not_lost_silently(): void
    {
        $page = Page::create(['title' => 'Статут']);
        $menu = Menu::factory()->create(['title' => 'Документи', 'page_id' => $page->id]);
        $page->delete();

        $field = $this->actingAs($this->admin)->get(route('admin.menus.edit', $menu))->viewData('formConfig')['fields']['page_id'];
        $this->assertSame($page->id, $field['value']);
        $this->assertSame(
            ["{$page->id} | Статут (видалена, оберіть іншу сторінку)"],
            $field['options']->pluck('display_name')->all(),
        );

        $this->actingAs($this->admin)->patch(route('admin.menus.update', $menu), [
            'title' => 'Нова назва',
            'slug' => $menu->slug,
            'page_id' => $page->id,
        ])->assertSessionHasErrors(['page_id' => 'Цю сторінку видалено: відновіть її або оберіть іншу.']);

        $this->assertSame($page->id, $menu->fresh()->page_id);
    }

    public function test_menu_slug_with_characters_that_break_the_address_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.menus.store'), ['title' => 'Статут', 'slug' => 'statut/2026'])
            ->assertSessionHasErrors('slug');
    }

    public function test_empty_publish_is_rejected_instead_of_server_error(): void
    {
        $record = Menu::factory()->create(['publish' => true]);
        $admin = $this->actingAs($this->admin);

        $admin->post(route('admin.menus.store'), ['title' => 'Розділ', 'publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.menus.publish', $record), ['publish' => ''])->assertSessionHasErrors('publish');
        $admin->post(route('admin.menus.publish', $record))->assertSessionHasErrors('publish');

        $this->assertDatabaseCount('menus', 1);
        $this->assertTrue($record->fresh()->publish);
    }

    public function test_array_instead_of_value_gives_form_error_instead_of_server_error(): void
    {
        foreach (['title', 'slug', 'parent_id', 'page_id'] as $field) {
            $this->actingAs($this->admin)
                ->from(route('admin.menus.create'))
                ->followingRedirects()
                ->post(route('admin.menus.store'), ['title' => 'Розділ', $field => ['x']])
                ->assertOk()
                ->assertViewIs('admin.pages.menu.create')
                ->assertViewHas('errors', fn ($errors) => $errors->has($field));
        }
    }
}
