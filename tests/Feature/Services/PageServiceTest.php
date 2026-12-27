<?php

namespace Tests\Feature\Services;

use App\Data\PageData;
use App\Models\Page;
use App\Models\PageBlock;
use App\Services\Page\PageServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Зберігає сторінку з тією ж назвою й надісланими блоками — як форма редагування, відкрита з усіма наявними.
     */
    private function saveBlocks(Page $page, array $blocks): void
    {
        app(PageServiceInterface::class)->update($page, PageData::from(['title' => $page->title]), $blocks, $page->blocks()->pluck('id')->all());
    }

    public function test_it_creates_new_blocks_with_uploaded_files_and_sort_order(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();
        $file = UploadedFile::fake()->create('statut.pdf', 10, 'application/pdf');

        $data = [
            'blocks' => [
                [
                    'title' => 'Перший блок',
                    'text' => 'Текст першого блоку',
                    'file' => $file,
                    'publish' => true,
                    'sort_order' => 10,
                ],
                [
                    'title' => 'Другий блок',
                    'text' => 'Текст другого блоку',
                    'publish' => false,
                ],
            ],
        ];

        $this->saveBlocks($page, $data['blocks']);

        $this->assertDatabaseCount('page_blocks', 2);

        $firstBlock = PageBlock::where('title', 'Перший блок')->first();
        $this->assertNotNull($firstBlock);
        $this->assertEquals($page->id, $firstBlock->page_id);
        $this->assertEquals('Текст першого блоку', $firstBlock->text);
        $this->assertTrue($firstBlock->publish);
        $this->assertEquals(10, $firstBlock->sort_order);
        $this->assertNotNull($firstBlock->file);

        Storage::disk('public')->assertExists($firstBlock->file);

        $secondBlock = PageBlock::query()->where('title', 'Другий блок')->first();
        $this->assertNotNull($secondBlock);
        $this->assertNull($secondBlock->file);
        $this->assertFalse($secondBlock->publish);
        $this->assertEquals(1, $secondBlock->sort_order);
    }

    public function test_it_deletes_old_file_from_storage_if_block_is_removed(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();

        $oldFilePath = 'page-blocks/old_image.jpg';
        Storage::disk('public')->put($oldFilePath, 'fake content');

        PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Старий блок',
            'file' => $oldFilePath,
            'publish' => true,
            'sort_order' => 0,
        ]);

        Storage::disk('public')->assertExists($oldFilePath);

        $data = ['blocks' => []];

        $this->saveBlocks($page, $data['blocks']);

        $this->assertDatabaseCount('page_blocks', 0);

        Storage::disk('public')->assertMissing($oldFilePath);
    }

    public function test_it_keeps_old_file_if_block_remains_unchanged(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();
        $filePath = 'page-blocks/keep_me.jpg';
        Storage::disk('public')->put($filePath, 'fake content');

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Незмінний блок',
            'file' => $filePath,
            'publish' => true,
            'sort_order' => 0,
        ]);

        $data = [
            'blocks' => [
                [
                    'id' => $block->id,
                    'title' => 'Оновлена назва блоку',
                    'publish' => true,
                    'sort_order' => 0,
                ],
            ],
        ];

        $this->saveBlocks($page, $data['blocks']);
        $this->assertDatabaseCount('page_blocks', 1);

        $currentBlock = PageBlock::first();
        $this->assertEquals('Оновлена назва блоку', $currentBlock->title);
        $this->assertEquals($filePath, $currentBlock->file);

        Storage::disk('public')->assertExists($filePath);
    }

    public function test_it_deletes_old_file_and_stores_new_one_on_file_replacement(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();

        $oldFilePath = 'page-blocks/to_be_replaced.jpg';
        Storage::disk('public')->put($oldFilePath, 'old content');

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Блок із заміною фото',
            'file' => $oldFilePath,
            'publish' => true,
            'sort_order' => 0,
        ]);

        $newFile = UploadedFile::fake()->create('fresh_load.pdf', 10, 'application/pdf');
        $data = [
            'blocks' => [
                [
                    'id' => $block->id,
                    'title' => 'Блок із заміною фото',
                    'file' => $newFile,
                    'publish' => true,
                    'sort_order' => 0,
                ],
            ],
        ];

        $this->saveBlocks($page, $data['blocks']);

        $currentBlock = PageBlock::query()->first();

        Storage::disk('public')->assertMissing($oldFilePath);

        $this->assertSame($block->id, $currentBlock->id);
        $this->assertNotNull($currentBlock->file);
        $this->assertNotEquals($oldFilePath, $currentBlock->file);
        Storage::disk('public')->assertExists($currentBlock->file);
    }

    public function test_it_updates_existing_block_in_place_keeping_its_creation_date_and_uuid(): void
    {
        $page = Page::factory()->create();
        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Стара назва',
            'publish' => true,
            'sort_order' => 0,
        ]);

        $this->travel(3)->days();

        $this->saveBlocks($page, [
            ['id' => $block->id, 'title' => 'Нова назва', 'publish' => true, 'sort_order' => 0],
        ]);

        $this->assertDatabaseCount('page_blocks', 1);

        $currentBlock = PageBlock::query()->firstOrFail();
        $this->assertSame($block->id, $currentBlock->id);
        $this->assertSame($block->uuid, $currentBlock->uuid);
        $this->assertTrue($block->created_at->equalTo($currentBlock->created_at));
        $this->assertSame('Нова назва', $currentBlock->title);
        $this->assertTrue($currentBlock->updated_at->greaterThan($block->updated_at));
    }

    public function test_unchanged_block_keeps_its_updated_at(): void
    {
        $page = Page::factory()->create();
        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Незмінний блок',
            'text' => 'Текст',
            'publish' => true,
            'sort_order' => 0,
        ]);

        $this->travel(1)->day();

        $this->saveBlocks($page, [
            ['id' => $block->id, 'title' => 'Незмінний блок', 'text' => 'Текст', 'publish' => true, 'sort_order' => 0],
        ]);

        $this->assertTrue($block->updated_at->equalTo($block->fresh()->updated_at));
    }

    public function test_it_creates_new_blocks_and_deletes_removed_ones_next_to_kept_blocks(): void
    {
        $page = Page::factory()->create();
        $kept = PageBlock::query()->create(['page_id' => $page->id, 'title' => 'Лишається', 'publish' => true, 'sort_order' => 0]);
        $removed = PageBlock::query()->create(['page_id' => $page->id, 'title' => 'Видаляється', 'publish' => true, 'sort_order' => 1]);

        $this->saveBlocks($page, [
            ['id' => $kept->id, 'title' => 'Лишається', 'publish' => true, 'sort_order' => 0],
            ['title' => 'Новий', 'publish' => true, 'sort_order' => 1],
        ]);

        $this->assertSame(['Лишається', 'Новий'], $page->blocks()->pluck('title')->all());
        $this->assertSame($kept->id, $page->blocks()->first()->id);
        $this->assertDatabaseMissing('page_blocks', ['id' => $removed->id]);
    }

    public function test_block_id_of_another_page_creates_new_block_and_leaves_foreign_block_untouched(): void
    {
        $page = Page::factory()->create();
        $otherPage = Page::factory()->create();
        $foreignBlock = PageBlock::query()->create([
            'page_id' => $otherPage->id,
            'title' => 'Чужий блок',
            'publish' => true,
            'sort_order' => 0,
        ]);

        $this->saveBlocks($page, [
            ['id' => $foreignBlock->id, 'title' => 'Підмінений блок', 'publish' => true, 'sort_order' => 0],
        ]);

        $this->assertDatabaseHas('page_blocks', ['id' => $foreignBlock->id, 'page_id' => $otherPage->id, 'title' => 'Чужий блок']);
        $this->assertSame(['Підмінений блок'], $page->blocks()->pluck('title')->all());
        $this->assertNotSame($foreignBlock->id, $page->blocks()->first()->id);
    }

    public function test_submitted_old_file_is_not_stored_as_block_file(): void
    {
        $page = Page::factory()->create();
        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'title' => 'Блок без файлу',
            'publish' => true,
            'sort_order' => 0,
        ]);

        $this->saveBlocks($page, [
            ['id' => $block->id, 'title' => 'Блок без файлу', 'old_file' => '../.env', 'publish' => true, 'sort_order' => 0],
            ['title' => 'Новий блок', 'old_file' => '../.env', 'publish' => true, 'sort_order' => 1],
        ]);

        $this->assertSame([null, null], $page->blocks()->pluck('file')->all());
    }

    public function test_uploaded_block_file_is_stored_with_its_document_extension(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();

        $this->saveBlocks($page, [
            ['title' => 'Кошторис', 'file' => UploadedFile::fake()->create('koshtorys.XLSX', 10), 'publish' => true],
        ]);

        $file = $page->blocks()->value('file');

        $this->assertStringStartsWith('page-blocks/', $file);
        $this->assertStringEndsWith('.xlsx', $file);
        Storage::disk('public')->assertExists($file);
    }

    public function test_block_file_with_not_allowed_extension_is_not_stored(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        $this->saveBlocks($page, [
            ['title' => 'Сторінка', 'file' => UploadedFile::fake()->create('page.html', 1), 'publish' => true],
        ]);
    }

    public function test_failed_update_keeps_page_blocks_and_files_unchanged(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create(['title' => 'Стара назва']);
        Storage::disk('public')->put('page-blocks/a.pdf', 'a');
        Storage::disk('public')->put('page-blocks/b.pdf', 'b');
        $replaced = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'A', 'file' => 'page-blocks/a.pdf']);
        $removed = PageBlock::factory()->create(['page_id' => $page->id, 'title' => 'B', 'file' => 'page-blocks/b.pdf']);

        // Збій на останньому кроці: новий блок не вдається створити
        PageBlock::creating(fn () => throw new \RuntimeException('Збій бази'));

        try {
            app(PageServiceInterface::class)->update($page, PageData::from(['title' => 'Нова назва']), [
                ['id' => $replaced->id, 'title' => 'A змінений', 'file' => UploadedFile::fake()->create('new.pdf', 10)],
                ['title' => 'Новий блок'],
            ], [$replaced->id, $removed->id]);
            $this->fail('Очікувався виняток');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Збій бази', $exception->getMessage());
        }

        $this->assertSame('Стара назва', $page->fresh()->title);
        $this->assertSame(['A' => 'page-blocks/a.pdf', 'B' => 'page-blocks/b.pdf'], $page->blocks()->orderBy('title')->pluck('file', 'title')->all());
        $this->assertNotNull($removed->fresh());
        $this->assertEqualsCanonicalizing(['page-blocks/a.pdf', 'page-blocks/b.pdf'], Storage::disk('public')->allFiles());
    }

    public function test_failed_create_leaves_no_page_and_no_files(): void
    {
        Storage::fake('public');

        PageBlock::creating(fn () => throw new \RuntimeException('Збій бази'));

        try {
            app(PageServiceInterface::class)->create(PageData::from(['title' => 'Документи']), [
                ['title' => 'Статут', 'file' => UploadedFile::fake()->create('statut.pdf', 10)],
            ]);
            $this->fail('Очікувався виняток');
        } catch (\RuntimeException) {
        }

        $this->assertDatabaseCount('pages', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_blank_new_block_is_not_stored_but_block_with_only_video_is(): void
    {
        $page = Page::factory()->create();
        $video = '<p><iframe src="//www.youtube.com/embed/abc"></iframe></p>';
        $videoFile = '<p><video controls="" src="https://example.com/film.mp4"></video></p>';

        $this->saveBlocks($page, [
            ['title' => null, 'text' => '<p>&nbsp;<br></p>', 'publish' => true, 'sort_order' => 0],
            ['title' => null, 'text' => $video, 'publish' => true, 'sort_order' => 1],
            ['title' => null, 'text' => $videoFile, 'publish' => true, 'sort_order' => 2],
        ]);

        $this->assertSame([$video, $videoFile], $page->blocks()->pluck('text')->all());
    }

    public function test_blocks_with_equal_sort_order_keep_the_order_they_were_created_in(): void
    {
        $page = Page::factory()->create();
        [$first, $second] = PageBlock::factory()->count(2)->create(['page_id' => $page->id, 'sort_order' => 2])->all();

        $this->assertSame([$first->id, $second->id], $page->blocks()->pluck('id')->all());
        $this->assertStringContainsString('order by "sort_order" asc, "id" asc', $page->blocks()->toSql());
    }

    public function test_existing_block_can_be_cleared_without_being_deleted(): void
    {
        $page = Page::factory()->create();
        $block = PageBlock::factory()->create(['page_id' => $page->id]);

        $this->saveBlocks($page, [['id' => $block->id, 'title' => null, 'text' => null, 'publish' => true]]);

        $this->assertNull($block->fresh()->text);
    }

    public function test_files_follow_the_callers_transaction_when_it_fails_after_saving(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create();
        Storage::disk('public')->put('page-blocks/old.pdf', 'old');
        $block = PageBlock::factory()->create(['page_id' => $page->id, 'file' => 'page-blocks/old.pdf']);

        try {
            DB::transaction(function () use ($page, $block): void {
                $this->saveBlocks($page, [
                    ['id' => $block->id, 'title' => 'Статут', 'file' => UploadedFile::fake()->create('new.pdf', 10)],
                ]);

                throw new \RuntimeException('Збій після збереження сторінки');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame('page-blocks/old.pdf', $block->fresh()->file);
        $this->assertSame(['page-blocks/old.pdf'], Storage::disk('public')->allFiles());
    }
}
