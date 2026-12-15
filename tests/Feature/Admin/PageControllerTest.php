<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_page_can_be_created_with_blocks(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи школи',
            'blocks' => [
                ['title' => 'Статут', 'text' => '<p>Текст статуту</p>', 'publish' => true],
                ['title' => 'Кошторис', 'text' => '<p>Текст кошторису</p>'],
            ],
            'redirect_after' => 'save_and_close',
        ]);

        $response->assertRedirect(route('admin.page.index'));
        $response->assertSessionHas('success', 'Сторінку успішно створено!');

        $page = Page::query()->where('title', 'Документи школи')->firstOrFail();

        $this->assertDatabaseHas('page_blocks', [
            'page_id' => $page->id, 'title' => 'Статут', 'publish' => true, 'sort_order' => 0,
        ]);
        $this->assertDatabaseHas('page_blocks', [
            'page_id' => $page->id, 'title' => 'Кошторис', 'publish' => false, 'sort_order' => 1,
        ]);
    }

    public function test_page_update_replaces_blocks(): void
    {
        $page = Page::factory()->create(['title' => 'Стара назва']);
        $page->blocks()->create(['title' => 'Старий блок', 'publish' => true, 'sort_order' => 0]);

        $response = $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Нова назва',
            'blocks' => [
                ['title' => 'Новий блок', 'text' => '<p>Оновлений текст</p>', 'publish' => true],
            ],
            'redirect_after' => 'save_and_close',
        ]);

        $response->assertRedirect(route('admin.page.index'));
        $response->assertSessionHas('success', 'Сторінку успішно оновлено!');

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'Нова назва']);
        $this->assertSame(['Новий блок'], $page->blocks()->pluck('title')->all());
    }

    public function test_page_update_without_blocks_removes_them(): void
    {
        $page = Page::factory()->create();
        $page->blocks()->create(['title' => 'Блок для видалення', 'publish' => true, 'sort_order' => 0]);

        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Сторінка без блоків',
            'redirect_after' => 'save_and_close',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $page->blocks()->count());
    }

    public function test_page_requires_title(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => '',
            'redirect_after' => 'save_and_close',
        ]);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('pages', 0);
    }

    public function test_page_can_be_deleted(): void
    {
        $page = Page::factory()->create();
        $otherPage = Page::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('admin.page.destroy', $page));

        $response->assertRedirect(route('admin.page.index'));
        $response->assertSessionHas('success', 'Сторінку успішно видалено!');

        $this->assertSoftDeleted('pages', ['id' => $page->id]);
        $this->assertNotSoftDeleted('pages', ['id' => $otherPage->id]);
    }

    public function test_index_can_search_pages(): void
    {
        Page::factory()->create(['title' => 'Розклад уроків']);
        Page::factory()->create(['title' => 'Публічна інформація']);

        $response = $this->actingAs($this->admin)->get(route('admin.page.index', ['query' => 'Розклад']));

        $response->assertOk();
        $pages = $response->viewData('pages');
        $this->assertCount(1, $pages);
        $this->assertSame('Розклад уроків', $pages->first()->title);
    }

    public function test_guest_cannot_create_page(): void
    {
        $this->post(route('admin.page.store'), ['title' => 'Гостьова сторінка'])->assertRedirect('/login');

        $this->assertDatabaseCount('pages', 0);
    }
}
