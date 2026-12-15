<?php

declare(strict_types=1);

namespace App\Services\Page;

use App\Data\MenuData;
use App\Data\PageData;
use App\Models\Page;
use App\Repositories\MenuRepository;
use App\Repositories\PageRepository;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\Data;

class PageService extends BaseService implements PageServiceInterface
{
    /**
     * Каталог файлів блоків на диску public.
     */
    private const BLOCK_FILES_DIRECTORY = 'page-blocks';

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly MenuRepository $menuRepository,
    ) {
        parent::__construct($pageRepository);
    }

    protected function dataClass(): string
    {
        return PageData::class;
    }

    public function show(Model $model): Data
    {
        return PageData::from($this->pageRepository->withBlocks($model));
    }

    public function create(Data $data, array $blocks = []): Data
    {
        $page = $this->pageRepository->create($this->attributes($data));

        $this->syncBlocks($page, $blocks);

        return PageData::from($page);
    }

    public function update(Model $model, Data $data, array $blocks = []): Data
    {
        $page = $this->pageRepository->update($model, $this->attributes($data));

        $this->syncBlocks($page, $blocks);

        return PageData::from($page);
    }

    public function getInfoByMenuSlug(string $slug): MenuData
    {
        return MenuData::from($this->menuRepository->findBySlugWithPublishedPageBlocksOrFail($slug));
    }

    /**
     * Синхронізує блоки сторінки з надісланими: блок з id цієї сторінки оновлюється на місці (зберігає created_at
     * і uuid, тож дата на сайті — це дата створення блоку), блок без id або з чужим id створюється, а блоки, яких
     * немає серед надісланих, видаляються разом із файлом. Файл наявного блоку береться з бази; новий upload
     * замінює його, і старий файл видаляється з диска.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    private function syncBlocks(Page $page, array $blocks): void
    {
        $existingBlocks = $this->pageRepository->blocksOf($page)->keyBy('id');

        $submittedIds = collect($blocks)
            ->pluck('id')
            ->filter()
            ->map(fn (mixed $id) => (int) $id)
            ->all();

        foreach ($existingBlocks as $id => $existingBlock) {
            if (! in_array($id, $submittedIds, true)) {
                $this->deleteBlockFile($existingBlock->file);
                $this->pageRepository->deleteBlock($existingBlock);
            }
        }

        foreach ($blocks as $index => $block) {
            $existingBlock = isset($block['id']) ? $existingBlocks->get((int) $block['id']) : null;
            $uploadedFile = ($block['file'] ?? null) instanceof UploadedFile ? $block['file'] : null;

            $attributes = [
                'title' => $block['title'] ?? null,
                'text' => $block['text'] ?? null,
                'publish' => (bool) ($block['publish'] ?? false),
                'sort_order' => $block['sort_order'] ?? $index,
            ];

            if ($existingBlock === null) {
                $attributes['file'] = $uploadedFile?->store(self::BLOCK_FILES_DIRECTORY, 'public');

                $this->pageRepository->createBlock($page, $attributes);

                continue;
            }

            if ($uploadedFile !== null) {
                $this->deleteBlockFile($existingBlock->file);
                $attributes['file'] = $uploadedFile->store(self::BLOCK_FILES_DIRECTORY, 'public');
            }

            $this->pageRepository->updateBlock($existingBlock, $attributes);
        }
    }

    private function deleteBlockFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
