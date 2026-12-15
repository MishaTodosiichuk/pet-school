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
     * Замінює блоки сторінки надісланими. Блок зберігає свій файл через old_file; файл старого блоку видаляється
     * з диска, якщо блок прибрали або замінили файл новим завантаженням.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    private function syncBlocks(Page $page, array $blocks): void
    {
        $submittedOldFiles = collect($blocks)->pluck('old_file')->filter()->all();

        foreach ($this->pageRepository->blocksOf($page) as $oldBlock) {
            if (! $oldBlock->file) {
                continue;
            }

            $isBlockDeleted = ! in_array($oldBlock->file, $submittedOldFiles, true);
            $hasNewFile = collect($blocks)->contains(
                fn (array $block) => ($block['old_file'] ?? null) === $oldBlock->file && isset($block['file'])
            );

            if (($isBlockDeleted || $hasNewFile) && Storage::disk('public')->exists($oldBlock->file)) {
                Storage::disk('public')->delete($oldBlock->file);
            }
        }

        $this->pageRepository->deleteBlocks($page);

        foreach ($blocks as $index => $block) {
            $filePath = $block['old_file'] ?? null;

            if (($block['file'] ?? null) instanceof UploadedFile) {
                $filePath = $block['file']->store(self::BLOCK_FILES_DIRECTORY, 'public');
            }

            $this->pageRepository->createBlock($page, [
                'title' => $block['title'] ?? null,
                'text' => $block['text'] ?? null,
                'file' => $filePath,
                'publish' => (bool) ($block['publish'] ?? false),
                'sort_order' => $block['sort_order'] ?? $index,
            ]);
        }
    }
}
