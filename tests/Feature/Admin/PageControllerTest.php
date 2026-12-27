<?php

namespace Tests\Feature\Admin;

use App\Data\PageBlockData;
use App\Data\PageData;
use App\Enums\FormAction;
use App\Managers\IntegrateManagerPage;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use App\Services\Page\PageService;
use App\Services\Page\PageServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_shows_which_pages_are_not_visible_on_site(): void
    {
        $page = fn (string $title): int => Page::factory()->create(['title' => $title])->id;
        $hiddenSection = Menu::factory()->create(['publish' => false]);
        $section = Menu::factory()->create(['publish' => true]);

        $page('Без пункту');
        Menu::factory()->create(['title' => 'Чернетка', 'publish' => false, 'page_id' => $page('Прихований пункт')]);
        Menu::factory()->create(['title' => 'У прихованому', 'publish' => true, 'page_id' => $page('Прихований розділ')])->appendToNode($hiddenSection)->save();
        Menu::factory()->create(['title' => 'Статут', 'publish' => true, 'page_id' => $page('У розділі')])->appendToNode($section)->save();
        // Один з двох пунктів видно — сторінку на сайті можна відкрити
        $both = $page('Два пункти');
        Menu::factory()->create(['title' => 'Старий', 'publish' => false, 'page_id' => $both]);
        Menu::factory()->create(['title' => 'Новий', 'publish' => true, 'page_id' => $both]);

        // Пункт з опублікованими дочірніми лише розгортає їхній список, а чернетка серед дочірніх цьому не заважає
        $withChild = Menu::factory()->create(['title' => 'З дочірнім', 'publish' => true, 'page_id' => $page('Пункт з дочірнім')]);
        Menu::factory()->create(['publish' => true])->appendToNode($withChild)->save();
        $withDraft = Menu::factory()->create(['title' => 'З чернеткою', 'publish' => true, 'page_id' => $page('Пункт з чернеткою')]);
        Menu::factory()->create(['publish' => false])->appendToNode($withDraft)->save();

        // Старе меню з трьома рівнями: сайт показує лише два, тож третього не видно, а другий — звичайне посилання
        $second = Menu::factory()->create(['title' => 'Другий', 'publish' => true, 'page_id' => $page('Другий рівень')]);
        $second->appendToNode($section->refresh())->save();
        Menu::factory()->create(['title' => 'Третій', 'publish' => true, 'page_id' => $page('Третій рівень')])->appendToNode($second->refresh())->save();

        $response = $this->actingAs($this->admin)->get(route('admin.page.index'))->assertOk();

        $this->assertEquals([
            'Без пункту' => [null, false],
            'Прихований пункт' => ['Чернетка', false],
            'Прихований розділ' => ['У прихованому', false],
            'У розділі' => ['Статут', true],
            'Два пункти' => ['Новий', true],
            'Пункт з дочірнім' => ['З дочірнім', false],
            'Пункт з чернеткою' => ['З чернеткою', true],
            'Другий рівень' => ['Другий', true],
            'Третій рівень' => ['Третій', false],
        ], collect($response->viewData('pages')->items())
            ->mapWithKeys(fn (PageData $page) => [$page->title => [$page->menu_title, $page->in_visible_menu]])->all());

        $this->assertSame(1, substr_count($response->getContent(), '>Немає в меню<'));
        $this->assertSame(4, substr_count($response->getContent(), '>Приховано в меню<'));

        // Пошук і «Видалені» беруть той самий запит
        $this->get(route('admin.page.index', ['query' => 'Без']))->assertOk()->assertSee('Немає в меню');
        $this->get(route('admin.page.index', ['trashed' => 1]))->assertOk();
        $this->assertArrayNotHasKey('menu_title', app(IntegrateManagerPage::class)->getTableConfig(trashed: true)['columns']);
    }

    public function test_index_lists_pages_as_data_objects(): void
    {
        Page::factory()->create();

        $pages = $this->actingAs($this->admin)->get(route('admin.page.index'))->viewData('pages');

        $this->assertInstanceOf(PageData::class, $pages->first());
    }

    public function test_create_page_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.page.create'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.page.create');
        $response->assertSee('name="blocks[0][title]"', false);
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
        $this->assertSame(['Перший блок', 'Другий блок'], $response->viewData('page')->blocks->pluck('title')->all());
        $this->assertContainsOnlyInstancesOf(PageBlockData::class, $response->viewData('page')->blocks);
        $response->assertSeeInOrder(['value="Перший блок"', 'value="Другий блок"'], false);
        $response->assertSee('href="'.Storage::disk('public')->url('page-blocks/b.pdf').'"', false);
        $response->assertDontSee('[old_file]', false);
        $response->assertSee('name="blocks[0][id]" value="'.$first->id.'"', false);
        $response->assertSee('name="blocks[1][id]" value="'.$second->id.'"', false);
        $response->assertDontSee('name="blocks[__INDEX__][id]"', false);
    }

    public function test_document_links_do_not_depend_on_default_disk(): void
    {
        config(['filesystems.default' => 's3']);

        $page = Page::factory()->create();
        PageBlock::factory()->create(['page_id' => $page->id, 'publish' => true, 'file' => 'page-blocks/statut.pdf']);
        Menu::factory()->create(['slug' => 'statut', 'page_id' => $page->id, 'publish' => true]);

        $this->actingAs($this->admin)->get(route('admin.page.edit', $page))
            ->assertOk()
            ->assertSee('href="/storage/page-blocks/statut.pdf"', false);
        $this->getJson(route('get-page-info-by-slug', ['slug' => 'statut']))
            ->assertJsonPath('page.blocks.0.filePath', '/storage/page-blocks/statut.pdf');
    }

    public function test_block_order_outside_database_range_is_rejected_instead_of_server_error(): void
    {
        foreach (['-1', '2147483648'] as $order) {
            $this->actingAs($this->admin)->post(route('admin.page.store'), [
                'title' => 'Документи',
                'blocks' => [['title' => 'Статут', 'sort_order' => $order]],
            ])->assertSessionHasErrors('blocks.0.sort_order');
        }

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_block_with_non_numeric_key_gets_numeric_order(): void
    {
        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => ['abc' => ['title' => 'Перший'], 'x' => ['title' => 'Другий']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Перший' => 0, 'Другий' => 1], PageBlock::query()->orderBy('id')->pluck('sort_order', 'title')->all());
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
            'redirect_after' => FormAction::SaveAndClose->value,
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
            'loaded_blocks' => "{$kept->id},{$removed->id}",
            'blocks' => [
                ['id' => $kept->id, 'title' => 'Наявний блок, оновлений', 'publish' => true, 'sort_order' => 0],
                ['title' => 'Новий блок', 'text' => '<p>Оновлений текст</p>', 'publish' => true, 'sort_order' => 1],
            ],
            'redirect_after' => FormAction::SaveAndClose->value,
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
        $block = $page->blocks()->create(['title' => 'Блок для видалення', 'publish' => true, 'sort_order' => 0]);

        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Сторінка без блоків',
            'loaded_blocks' => (string) $block->id,
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $page->blocks()->count());
    }

    public function test_page_requires_title(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => '',
            'redirect_after' => FormAction::SaveAndClose->value,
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

    /**
     * Справжній завантажений файл: фейки UploadedFile::fake() визначають MIME за іменем, а перевірка йде за вмістом.
     */
    private function uploadedFileWithContent(string $clientName, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'page-block-');
        file_put_contents($path, $content);

        return new UploadedFile($path, $clientName, null, null, true);
    }

    /**
     * Документ .docx, який finfo розпізнає як application/zip (так буває зі справжніми docx/xlsx: залежить від того,
     * як програма запакувала архів).
     */
    private function docxDetectedAsZip(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'page-block-');

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('docProps/app.xml', '<Properties/>');
        $zip->close();

        return new UploadedFile($path, 'statut.docx', null, null, true);
    }

    public function test_create_form_is_shown_again_with_entered_blocks_after_validation_error(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.create'))
            ->followingRedirects()
            ->post(route('admin.page.store'), [
                'title' => 'ab',
                'blocks' => [['title' => 'Статут', 'publish' => '1', 'sort_order' => '0']],
                'redirect_after' => 'save',
            ]);

        $response->assertOk();
        $response->assertSee('value="Статут"', false);
        $response->assertDontSee('name="blocks[0][id]"', false);
        $this->assertDatabaseCount('pages', 0);
    }

    public function test_edit_form_keeps_block_ids_and_new_blocks_after_validation_error(): void
    {
        $page = Page::factory()->create();
        $kept = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Наявний', 'sort_order' => 0]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), [
                'title' => 'ab',
                'blocks' => [
                    ['id' => $kept->id, 'title' => 'Наявний', 'sort_order' => '0'],
                    ['title' => 'Новий', 'sort_order' => '1'],
                ],
                'redirect_after' => 'save',
            ]);

        $response->assertOk();
        $response->assertSee('name="blocks[0][id]" value="'.$kept->id.'"', false);
        $response->assertSee('value="Новий"', false);
        $response->assertDontSee('name="blocks[1][id]"', false);
    }

    public function test_edit_form_does_not_bring_back_removed_blocks_after_validation_error(): void
    {
        $page = Page::factory()->create();
        PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Прибраний блок', 'sort_order' => 0]);

        // Усі блоки прибрано у формі: ключа blocks у запиті немає
        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), [
                'title' => 'ab',
                'redirect_after' => 'save',
            ]);

        $response->assertOk();
        $response->assertDontSee('Прибраний блок');
        $response->assertDontSee('name="blocks[0][id]"', false);
        // Лишається один порожній блок, як у формі сторінки без блоків
        $response->assertSee('name="blocks[0][title]"', false);
    }

    public function test_edit_form_keeps_gapped_block_indexes_and_current_file_after_validation_error(): void
    {
        $page = Page::factory()->create();
        $first = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Перший', 'sort_order' => 0]);
        $last = PageBlock::factory()->create([
            'page_id' => $page->id,
            'title' => 'Останній',
            'file' => 'page-blocks/statut.pdf',
            'sort_order' => 2,
        ]);

        // Середній блок прибрано у формі: індекси 0 і 2. admin.js рахує наступний індекс від найбільшого data-index,
        // тож новий блок отримає 3 і не перезапише поля блоку з індексом 2.
        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), [
                'title' => 'ab',
                'blocks' => [
                    0 => ['id' => $first->id, 'title' => 'Перший', 'sort_order' => '0'],
                    2 => ['id' => $last->id, 'title' => 'Останній', 'sort_order' => '1'],
                ],
                'redirect_after' => 'save',
            ]);

        $response->assertOk();
        $response->assertSee('data-index="2"', false);
        $response->assertSee('name="blocks[2][id]" value="'.$last->id.'"', false);
        // Файли не потрапляють в old(): поточний файл наявного блоку береться зі збереженої сторінки
        $response->assertSee(Storage::disk('public')->url('page-blocks/statut.pdf'), false);
    }

    public function test_block_text_with_image_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => [['title' => 'Статут', 'text' => '<p>Текст</p><IMG src="data:image/png;base64,iVBORw0KGgo=">']],
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['blocks.0.text' => 'У тексті блоку є фото, якого немає на сайті. Приберіть його й додайте файлом: кнопкою «Картинка» в редакторі.']);

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_block_text_longer_than_limit_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => [['title' => 'Статут', 'text' => str_repeat('а', 20001)]],
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['blocks.0.text' => 'Текст блоку не може бути довшим за 20000 символів.']);

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_page_with_legacy_block_text_over_limits_can_be_saved_while_that_text_is_unchanged(): void
    {
        // Блоки, збережені до обмежень: з base64-зображенням (переноси рядків \n) і довший за ліміт
        $imageText = "<p>Текст</p>\n<img src=\"data:image/png;base64,iVBORw0KGgo=\">";
        $longText = str_repeat('а', 20001);
        $page = Page::factory()->create(['title' => 'Стара назва']);
        $withImage = $page->blocks()->create(['title' => 'З картинкою', 'text' => $imageText, 'publish' => true, 'sort_order' => 0]);
        $long = $page->blocks()->create(['title' => 'Довгий', 'text' => $longText, 'publish' => true, 'sort_order' => 1]);

        // Браузер надсилає переноси рядків textarea як \r\n: текст той самий
        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Нова назва',
            'blocks' => [
                ['id' => $withImage->id, 'title' => 'З картинкою', 'text' => str_replace("\n", "\r\n", $imageText), 'publish' => true, 'sort_order' => 0],
                ['id' => $long->id, 'title' => 'Довгий, нова назва', 'text' => $longText, 'publish' => true, 'sort_order' => 1],
            ],
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.page.index'));

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'Нова назва']);
        $this->assertDatabaseHas('page_blocks', ['id' => $long->id, 'title' => 'Довгий, нова назва']);

        // Змінений старий текст і новий блок перевіряються вже з обмеженнями
        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Ще новіша назва',
            'blocks' => [
                ['id' => $withImage->id, 'title' => 'З картинкою', 'text' => $imageText.'<p>Ще</p>', 'publish' => true, 'sort_order' => 0],
                ['id' => $long->id, 'title' => 'Довгий', 'text' => $longText.'а', 'publish' => true, 'sort_order' => 1],
                ['title' => 'Новий', 'text' => $imageText, 'publish' => true, 'sort_order' => 2],
            ],
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors([
            'blocks.0.text' => 'У тексті блоку є фото, якого немає на сайті. Приберіть його й додайте файлом: кнопкою «Картинка» в редакторі.',
            'blocks.1.text' => 'Текст блоку не може бути довшим за 20000 символів.',
            'blocks.2.text' => 'У тексті блоку є фото, якого немає на сайті. Приберіть його й додайте файлом: кнопкою «Картинка» в редакторі.',
        ]);

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'Нова назва']);
    }

    public function test_block_field_errors_are_shown_under_their_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.create'))
            ->followingRedirects()
            ->post(route('admin.page.store'), [
                'title' => 'Документи',
                'blocks' => [['title' => str_repeat('а', 256), 'text' => '<p><img src="x.png"></p>', 'sort_order' => '0']],
                'redirect_after' => 'save',
            ]);

        $response->assertOk();
        $response->assertSee('У тексті блоку є фото, якого немає на сайті. Приберіть його й додайте файлом: кнопкою «Картинка» в редакторі.');
        $response->assertSee('name="blocks[0][title]"', false);
        $this->assertMatchesRegularExpression(
            '/class="form-control\s+is-invalid\s*"\s+placeholder="[^"]*"\s+value="а{256}"/u',
            $response->getContent(),
        );
        $this->assertDatabaseCount('pages', 0);
    }

    public function test_block_file_with_html_or_svg_content_named_as_document_is_rejected(): void
    {
        Storage::fake('public');

        foreach ([
            '<html><body><script>alert(document.domain)</script></body></html>',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        ] as $content) {
            $this->actingAs($this->admin)->post(route('admin.page.store'), [
                'title' => 'Документи',
                'blocks' => [['title' => 'Статут', 'file' => $this->uploadedFileWithContent('statut.pdf', $content)]],
                'redirect_after' => 'save',
            ])->assertSessionHasErrors('blocks.0.file');
        }

        $this->assertDatabaseCount('pages', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_block_documents_are_accepted_and_stored_with_their_own_extension(): void
    {
        Storage::fake('public');

        $docx = $this->docxDetectedAsZip();
        $this->assertSame('application/zip', $docx->getMimeType());

        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => [
                ['title' => 'PDF', 'file' => $this->uploadedFileWithContent('statut.pdf', "%PDF-1.4\n%%EOF")],
                ['title' => 'DOCX', 'file' => $docx],
            ],
            'redirect_after' => 'save',
        ])->assertSessionHasNoErrors();

        $files = Page::query()->firstOrFail()->blocks()->pluck('file', 'title');

        $this->assertStringEndsWith('.pdf', $files['PDF']);
        $this->assertStringEndsWith('.docx', $files['DOCX']);
        Storage::disk('public')->assertExists([$files['PDF'], $files['DOCX']]);
    }

    public function test_update_rejects_the_same_block_id_twice(): void
    {
        $page = Page::factory()->create();
        $first = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Перший']);
        $second = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Другий']);

        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => $page->title,
            'blocks' => [
                ['id' => $first->id, 'title' => 'Перший'],
                ['id' => $first->id, 'title' => 'Підмінений'],
            ],
            'redirect_after' => 'save',
        ])->assertSessionHasErrors(['blocks.0.id', 'blocks.1.id']);

        $this->assertSame('Перший', $first->fresh()->title);
        $this->assertNotNull($second->fresh());
    }

    public function test_deleted_page_can_be_restored_with_its_blocks_and_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('page-blocks/statut.pdf', 'pdf');

        $page = Page::factory()->create(['title' => 'Статут']);
        PageBlock::factory()->create(['page_id' => $page->id, 'publish' => true, 'file' => 'page-blocks/statut.pdf']);
        Menu::factory()->create(['slug' => 'statut', 'page_id' => $page->id, 'publish' => true]);

        $this->actingAs($this->admin)->delete(route('admin.page.destroy', $page));
        $this->getJson(route('get-page-info-by-slug', ['slug' => 'statut']))->assertJsonPath('page', null);

        $trashed = $this->actingAs($this->admin)->get(route('admin.page.index', ['trashed' => 1]));
        $this->assertSame([$page->id], collect($trashed->viewData('pages')->items())->pluck('id')->all());

        $this->actingAs($this->admin)->patch(route('admin.page.restore', $page->id))
            ->assertRedirect(route('admin.page.index'));

        $this->assertNotSoftDeleted($page);
        Storage::disk('public')->assertExists('page-blocks/statut.pdf');
        $this->getJson(route('get-page-info-by-slug', ['slug' => 'statut']))
            ->assertJsonPath('page.title', 'Статут')
            ->assertJsonCount(1, 'page.blocks');
    }

    public function test_empty_blocks_value_is_rejected_instead_of_server_error(): void
    {
        $page = Page::factory()->create();
        $data = ['title' => 'Документи', 'blocks' => ''];

        $this->actingAs($this->admin)->post(route('admin.page.store'), $data)->assertSessionHasErrors('blocks');
        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), $data)->assertSessionHasErrors('blocks');

        $this->assertDatabaseCount('pages', 1);
    }

    public function test_block_that_is_not_an_array_is_rejected_instead_of_server_error(): void
    {
        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => ['x'],
            'redirect_after' => FormAction::SaveAndClose->value,
        ])->assertSessionHasErrors(['blocks.0' => 'Поле «Динамічний блок» має бути списком.']);

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_block_video_from_unsupported_site_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Сторінка',
            'blocks' => [['title' => 'Відео', 'text' => '<iframe src="//www.dailymotion.com/embed/video/x"></iframe>']],
        ])->assertSessionHasErrors('blocks.0.text');
    }

    public function test_edit_form_keeps_entered_block_values_after_validation_error(): void
    {
        $page = Page::factory()->create();
        $block = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'Збережена', 'publish' => true]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), [
                'title' => 'ab',
                'blocks' => [
                    ['id' => $block->id, 'title' => '', 'text' => 'Введений текст', 'publish' => '0'],
                    ['title' => 'Новий блок', 'publish' => '1'],
                ],
            ]);

        $items = $response->assertOk()->viewData('formConfig')['dynamicItems'];

        // Очищена назва й знята публікація лишаються такими, як їх лишив адмін, а не беруться зі збереженого блоку
        $this->assertEmpty($items[0]['fields']['title']['value']);
        $this->assertSame('0', $items[0]['fields']['publish']['value']);
        $this->assertSame('Введений текст', $items[0]['fields']['text']['value']);
        $this->assertNull($items[1]['id']);
        $this->assertSame('Новий блок', $items[1]['fields']['title']['value']);
    }

    public function test_form_knows_how_many_files_and_fields_php_accepts(): void
    {
        $this->actingAs($this->admin)->get(route('admin.page.create'))
            ->assertSee('data-max-files="'.ini_get('max_file_uploads').'"', false)
            ->assertSee('data-max-fields="'.ini_get('max_input_vars').'"', false);
    }

    public function test_document_field_shows_the_same_formats_and_size_limit_as_validation(): void
    {
        $this->actingAs($this->admin)->get(route('admin.page.create'))
            ->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx"', false)
            ->assertSee('PDF, Word або Excel, до 10 МБ');

        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            'blocks' => [['title' => 'Статут', 'file' => UploadedFile::fake()->create('statut.pdf', 10241, 'application/pdf')]],
        ])->assertSessionHasErrors('blocks.0.file');
    }

    public function test_outdated_form_does_not_delete_block_added_after_it_was_opened(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('page-blocks/new.pdf', 'pdf');

        $page = Page::factory()->create(['title' => 'Документи']);
        $known = PageBlock::factory()->create(['page_id' => $page->id, 'sort_order' => 0]);
        $edit = fn () => $this->actingAs($this->admin)->get(route('admin.page.edit', $page));
        $edit()->assertSee('name="loaded_blocks" value="'.$known->id.'"', false);

        // Тим часом блок із документом додали в іншій вкладці
        $added = PageBlock::factory()->create(['page_id' => $page->id, 'file' => 'page-blocks/new.pdf', 'sort_order' => 1]);

        // Помилка валідації не робить доданий блок «відомим» застарілій формі
        $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), ['title' => 'ab', 'loaded_blocks' => (string) $known->id])
            ->assertSee('name="loaded_blocks" value="'.$known->id.'"', false);

        // Свій блок форма прибирає, чужий лишається разом із файлом
        $this->actingAs($this->admin)
            ->patch(route('admin.page.update', $page), ['title' => 'Документи', 'loaded_blocks' => (string) $known->id])
            ->assertSessionHasNoErrors();

        $this->assertSame([$added->id], $page->blocks()->pluck('id')->all());
        Storage::disk('public')->assertExists('page-blocks/new.pdf');
        $edit()->assertSee('name="loaded_blocks" value="'.$added->id.'"', false);
    }

    public function test_form_without_list_of_loaded_blocks_deletes_nothing(): void
    {
        $page = Page::factory()->create(['title' => 'Документи']);
        PageBlock::factory()->create(['page_id' => $page->id]);

        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), ['title' => 'Документи'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->patch(route('admin.page.update', $page), ['title' => 'Документи', 'loaded_blocks' => '1,x'])
            ->assertSessionHasErrors('loaded_blocks');

        $this->assertSame(1, $page->blocks()->count());
    }

    public function test_array_instead_of_block_value_gives_form_error_instead_of_server_error(): void
    {
        $page = Page::factory()->create();

        foreach (['id', 'title', 'text', 'publish'] as $field) {
            $this->actingAs($this->admin)
                ->from(route('admin.page.edit', $page))
                ->followingRedirects()
                ->patch(route('admin.page.update', $page), ['title' => 'Документи', 'blocks' => [[$field => ['x']]]])
                ->assertOk()
                ->assertViewIs('admin.pages.page.edit')
                ->assertViewHas('errors', fn ($errors) => $errors->has("blocks.0.{$field}"));
        }

        $this->actingAs($this->admin)
            ->from(route('admin.page.edit', $page))
            ->followingRedirects()
            ->patch(route('admin.page.update', $page), ['title' => 'Документи', 'loaded_blocks' => ['1']])
            ->assertOk()
            ->assertViewHas('errors', fn ($errors) => $errors->has('loaded_blocks'));
    }
}
