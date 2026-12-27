<?php

namespace Tests\Feature\Admin;

use App\Models\Image;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PageBlockImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    /**
     * Адреса фото, яку редактор вставляє в текст.
     */
    private function uploadImage(string $name = 'photo.jpg'): string
    {
        return $this->actingAs($this->admin)
            ->postJson(route('admin.page.images.store'), ['image' => UploadedFile::fake()->image($name, 2000, 1000)])
            ->assertOk()
            ->json('data.url');
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function updatePage(Page $page, array $blocks): TestResponse
    {
        return $this->actingAs($this->admin)->patch(route('admin.page.update', $page), [
            'title' => 'Документи',
            'blocks' => $blocks,
            'loaded_blocks' => $page->blocks()->pluck('id')->implode(','),
        ]);
    }

    private function assertImageFilesExist(string $url, bool $exist): void
    {
        $path = str_replace('/storage/', '', $url);

        foreach ([$path, str_replace('-thumb.webp', '-thumb-small.webp', $path), str_replace('-thumb.webp', '.jpg', $path)] as $file) {
            $this->assertSame($exist, Storage::disk('public')->exists($file), $file);
        }
    }

    public function test_upload_returns_scaled_down_copy_with_its_own_size(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.page.images.store'), ['image' => UploadedFile::fake()->image('photo.jpg', 2000, 1000)]);

        $response->assertOk()->assertJson(['data' => ['width' => 1024, 'height' => 512]]);
        $this->assertStringStartsWith('/storage/uploads/page-blocks/', $response->json('data.url'));
        $this->assertImageFilesExist($response->json('data.url'), true);
    }

    public function test_upload_rejects_wrong_files_and_guests(): void
    {
        $this->postJson(route('admin.page.images.store'), ['image' => UploadedFile::fake()->image('photo.jpg')])
            ->assertUnauthorized();

        $wrongFiles = [
            UploadedFile::fake()->create('statut.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('big.jpg')->size(2049),
            null,
        ];

        foreach ($wrongFiles as $file) {
            $this->actingAs($this->admin)
                ->postJson(route('admin.page.images.store'), ['image' => $file])
                ->assertJsonValidationErrors('image');
        }

        $this->assertDatabaseCount('images', 0);
    }

    public function test_file_that_cannot_be_decoded_gives_field_error_and_leaves_no_files(): void
    {
        $png = UploadedFile::fake()->image('photo.png', 300, 300)->getContent();
        $broken = UploadedFile::fake()->createWithContent('photo.png', substr($png, 0, 60));

        $this->actingAs($this->admin)
            ->postJson(route('admin.page.images.store'), ['image' => $broken])
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_only_text_field_of_page_blocks_accepts_images(): void
    {
        $attribute = 'data-image-upload-url="'.route('admin.page.images.store').'"';

        $this->actingAs($this->admin)->get(route('admin.page.create'))->assertSee($attribute, false)->assertSee('data-max-image-kilobytes="2048"', false)->assertSee('data-max-image-pixels="16000000"', false);
        $this->actingAs($this->admin)->get(route('admin.news.create'))->assertDontSee('data-image-upload-url', false);
    }

    public function test_block_with_only_image_is_saved_and_linked_to_it(): void
    {
        $url = $this->uploadImage();

        $this->actingAs($this->admin)->post(route('admin.page.store'), [
            'title' => 'Документи',
            // Фото, скопійоване в редакторі: браузер вставляє повну адресу
            'blocks' => [['text' => "<p><img src=\"{$url}\"></p>"], ['text' => '<img src="http://localhost'.$url.'">']],
        ])->assertSessionHasNoErrors();

        $blocks = Page::query()->sole()->blocks;

        $this->assertCount(2, $blocks);
        $this->assertSame([1, 1], $blocks->map(fn ($block) => $block->images()->count())->all());
    }

    public function test_image_inserted_with_full_address_survives_change_of_site_domain(): void
    {
        $url = $this->uploadImage();
        $page = Page::factory()->create();
        $text = "<p><img alt=\"Клас\" src=\"http://localhost{$url}\"></p>";

        $this->updatePage($page, [['title' => 'Блок', 'text' => $text]])->assertSessionHasNoErrors();

        $block = $page->blocks()->sole();
        $this->assertSame("<p><img alt=\"Клас\" src=\"{$url}\"></p>", $block->text);

        // Збережено до того, як домен почали прибирати, а тепер сайт відкрито з іншого домену
        $block->update(['text' => $text]);

        $this->actingAs($this->admin)->patch('http://www.example.test'.route('admin.page.update', $page, false), [
            'title' => 'Нова назва',
            'blocks' => [['id' => $block->id, 'title' => 'Блок', 'text' => $text]],
            'loaded_blocks' => (string) $block->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'Нова назва']);
        $this->assertSame(1, $block->images()->count());
        $this->assertImageFilesExist($url, true);
    }

    public function test_large_legacy_base64_image_does_not_erase_block_text(): void
    {
        // Довше за pcre.backtrack_limit (1 000 000): вираз, який прибирає домен з адрес, на такому тексті не спрацьовує
        $text = '<p>Статут</p><img src="data:image/jpeg;base64,'.str_repeat('A', 1_100_000).'">';
        $page = Page::factory()->create();
        $block = $page->blocks()->create(['title' => 'Блок', 'text' => $text, 'publish' => true, 'sort_order' => 0]);

        $this->updatePage($page, [['id' => $block->id, 'title' => 'Нова назва', 'text' => $text]])->assertSessionHasNoErrors();

        $block->refresh();
        $this->assertSame('Нова назва', $block->title);
        $this->assertTrue($block->text === $text, 'Текст блоку змінився');
    }

    public function test_images_from_other_sites_and_missing_ones_are_rejected(): void
    {
        $url = $this->uploadImage();

        $sources = [
            'https://example.com/photo.jpg',
            'https://example.com'.$url,
            // Шлях наявного фото, але не адреса сайту: у браузері таке фото було б битим
            'file://'.$url,
            'javascript:'.$url,
            '//example.com'.$url,
            '/storage/uploads/page-blocks/missing-thumb.webp',
            '/storage/uploads/news/photo.jpg',
            'http:///',
        ];

        foreach ($sources as $source) {
            $this->actingAs($this->admin)->post(route('admin.page.store'), [
                'title' => 'Документи',
                'blocks' => [['text' => "<img src=\"{$url}\"><img src=\"{$source}\">"]],
            ])->assertSessionHasErrors('blocks.0.text');
        }

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_image_removed_from_text_or_with_its_block_is_deleted_with_files(): void
    {
        [$kept, $removed, $withBlock] = [$this->uploadImage(), $this->uploadImage(), $this->uploadImage()];
        $page = Page::factory()->create();

        $this->updatePage($page, [
            ['title' => 'Перший', 'text' => "<img src=\"{$kept}\"><img src=\"{$removed}\">"],
            ['title' => 'Другий', 'text' => "<img src=\"{$withBlock}\">"],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('images', 3);

        $this->updatePage($page, [
            ['id' => $page->blocks()->first()->id, 'title' => 'Перший', 'text' => "<img src=\"{$kept}\">"],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$kept], Image::query()->pluck('thumb_url')->all());
        $this->assertImageFilesExist($kept, true);
        $this->assertImageFilesExist($removed, false);
        $this->assertImageFilesExist($withBlock, false);
    }

    public function test_image_moved_to_another_block_or_used_in_two_is_kept(): void
    {
        [$moved, $shared] = [$this->uploadImage(), $this->uploadImage()];
        $page = Page::factory()->create();
        $other = Page::factory()->create();

        $this->updatePage($page, [['title' => 'Перший', 'text' => "<img src=\"{$moved}\"><img src=\"{$shared}\">"]]);
        $this->updatePage($other, [['title' => 'Інша сторінка', 'text' => "<img src=\"{$shared}\">"]]);

        // Старий блок прибрано, а його фото вставлено в новий
        $this->updatePage($page, [['title' => 'Новий', 'text' => "<img src=\"{$moved}\">"]])->assertSessionHasNoErrors();

        $this->assertImageFilesExist($moved, true);
        $this->assertImageFilesExist($shared, true);
        $this->assertDatabaseCount('page_block_image', 2);
    }

    public function test_prune_deletes_only_old_unused_editor_images(): void
    {
        [$used, $old] = [$this->uploadImage(), $this->uploadImage()];
        $this->updatePage(Page::factory()->create(), [['text' => "<img src=\"{$used}\">"]]);
        $seeded = Image::factory()->create(['disk' => 'public']);

        $this->travel(3)->days();
        $fresh = $this->uploadImage();

        $this->artisan('images:prune-unused')->expectsOutput('Видалено невикористаних фото: 1')->assertSuccessful();

        $this->assertImageFilesExist($old, false);
        $this->assertImageFilesExist($used, true);
        $this->assertImageFilesExist($fresh, true);
        $this->assertModelExists($seeded);
    }
}
