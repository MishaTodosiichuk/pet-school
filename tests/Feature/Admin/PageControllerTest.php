<?php

namespace Tests\Feature\Admin;

use App\Data\PageBlockData;
use App\Data\PageData;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use App\Services\Page\PageService;
use App\Services\Page\PageServiceInterface;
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

    public function test_index_lists_pages_as_data_objects(): void
    {
        Page::factory()->create();

        $pages = $this->actingAs($this->admin)->get(route('admin.page.index'))->viewData('pages');

        $this->assertInstanceOf(PageData::class, $pages->first());
    }

    public function test_page_service_is_bound_as_singleton(): void
    {
        $service = app(PageServiceInterface::class);

        $this->assertInstanceOf(PageService::class, $service);
        $this->assertSame($service, app(PageServiceInterface::class));
    }

    public function test_edit_form_renders_all_blocks_in_sort_order(): void
    {
        $page = Page::factory()->create();
        $second = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Другий блок', 'publish' => false, 'sort_order' => 1, 'file' => 'page-blocks/b.pdf']);
        $first = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Перший блок', 'publish' => true, 'sort_order' => 0]);

        $response = $this->actingAs($this->admin)->get(route('admin.page.edit', $page));

        $response->assertOk();
        $this->assertSame(['Перший блок', 'Другий блок'], $response->viewData('model')->blocks->pluck('title')->all());
        $this->assertContainsOnlyInstancesOf(PageBlockData::class, $response->viewData('model')->blocks);
        $response->assertSeeInOrder(['value="Перший блок"', 'value="Другий блок"'], false);
        $response->assertSee('name="blocks[1][old_file]" value="page-blocks/b.pdf"', false);
        $response->assertSee('name="blocks[0][id]" value="'.$first->id.'"', false);
        $response->assertSee('name="blocks[1][id]" value="'.$second->id.'"', false);
        $response->assertDontSee('name="blocks[__INDEX__][id]"', false);
    }

    public function test_edit_form_of_page_without_blocks_renders_one_empty_block(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.page.edit', $page));

        $response->assertOk();
        $response->assertSee('name="blocks[0][title]"', false);
        $response->assertDontSee('name="blocks[1][title]"', false);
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

    public function test_page_update_updates_existing_blocks_creates_new_and_removes_missing(): void
    {
        $page = Page::factory()->create(['title' => 'Стара назва']);
        $kept = $page->blocks()->create(['title' => 'Наявний блок', 'publish' => true, 'sort_order' => 0]);
        $removed = $page->blocks()->create(['title' => 'Старий блок', 'publish' => true, 'sort_order' => 1]);

        $response = $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Нова назва',
            'blocks' => [
                ['id' => $kept->id, 'title' => 'Наявний блок, оновлений', 'publish' => true, 'sort_order' => 0],
                ['title' => 'Новий блок', 'text' => '<p>Оновлений текст</p>', 'publish' => true, 'sort_order' => 1],
            ],
            'redirect_after' => 'save_and_close',
        ]);

        $response->assertRedirect(route('admin.page.index'));
        $response->assertSessionHas('success', 'Сторінку успішно оновлено!');

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'Нова назва']);
        $this->assertSame(['Наявний блок, оновлений', 'Новий блок'], $page->blocks()->pluck('title')->all());
        $this->assertDatabaseHas('page_blocks', ['id' => $kept->id, 'uuid' => $kept->uuid, 'title' => 'Наявний блок, оновлений']);
        $this->assertDatabaseMissing('page_blocks', ['id' => $removed->id]);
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
