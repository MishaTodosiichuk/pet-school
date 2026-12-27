<?php

declare(strict_types=1);

namespace App\Services\Page;

use App\Data\OptionData;
use App\Data\PageData;
use App\Enums\DocumentExtension;
use App\Models\Menu;
use App\Models\Page;
use App\Repositories\PageRepository;
use App\Services\BaseService;
use App\Services\Cache\PublicContentCacheInterface;
use App\Services\Concerns\ClearsPublicContentCache;
use App\Services\Concerns\KeepsUnavailableOption;
use App\Services\Concerns\RestoresRecords;
use App\Services\Image\ImageServiceInterface;
use App\Support\HtmlText;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Spatie\LaravelData\Data;

class PageService extends BaseService implements PageServiceInterface
{
    use ClearsPublicContentCache, KeepsUnavailableOption, RestoresRecords;

    /**
     * Каталог файлів блоків на диску public.
     */
    private const BLOCK_FILES_DIRECTORY = 'page-blocks';

    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly ImageServiceInterface $imageService,
        private readonly PublicContentCacheInterface $contentCache,
    ) {
        parent::__construct($pageRepository);
    }

    protected function dataClass(): string
    {
        return PageData::class;
    }

    protected function contentCache(): PublicContentCacheInterface
    {
        return $this->contentCache;
    }

    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator
    {
        return $this->pageRepository->paginate($search, $perPage, $onlyTrashed)->through(function (Page $page): PageData {
            $visibleMenu = $page->menus->first($this->isVisibleOnSite(...));

            return PageData::from([
                'id' => $page->id,
                'title' => $page->title,
                'menu_title' => ($visibleMenu ?? $page->menus->first())?->title,
                'in_visible_menu' => $visibleMenu !== null,
            ]);
        });
    }

    /**
     * Чи відкриває пункт меню свою сторінку на сайті. Сайт показує два рівні: пункт верхнього — без опублікованих
     * дочірніх (інакше він лише розгортає їхній список), пункт другого — в опублікованому розділі верхнього рівня.
     */
    private function isVisibleOnSite(Menu $menu): bool
    {
        if ($menu->parent_id === null) {
            return $menu->publish && $menu->children->isEmpty();
        }

        return $menu->publish && $menu->parent?->publish && $menu->parent->parent_id === null;
    }

    public function show(Model $model): PageData
    {
        return PageData::from($this->pageRepository->withBlocks($model));
    }

    public function create(Data $data, array $blocks = []): PageData
    {
        $page = $this->saveWithBlocks(
            fn (): Page => $this->pageRepository->create($this->attributes($data)),
            $blocks,
        );

        return PageData::from($page);
    }

    public function update(Model $model, Data $data, array $blocks = [], array $loadedBlockIds = []): PageData
    {
        $page = $this->saveWithBlocks(
            fn (): Page => $this->pageRepository->update($model, $this->attributes($data)),
            $blocks,
            $loadedBlockIds,
        );

        return PageData::from($page);
    }

    public function getOptions(?int $currentPageId = null): Collection
    {
        $options = $this->pageRepository->all(['id', 'title'])
            ->map(fn (Page $page) => new OptionData(id: $page->id, display_name: "{$page->id} | {$page->title}"))
            ->toBase();

        return $this->withUnavailableCurrent($options, $currentPageId, 'видалена, оберіть іншу сторінку');
    }

    public function getBlockTexts(Page $page): array
    {
        return $this->pageRepository->blocksOf($page)->pluck('text', 'id')->all();
    }

    public function findExistingId(?int $pageId): ?int
    {
        if ($pageId === null) {
            return null;
        }

        return $this->pageRepository->find($pageId)?->id;
    }

    /**
     * Зберігає сторінку й її блоки разом: або все, або нічого. Нові файли прибираються, якщо транзакція відкотилась
     * (зокрема транзакція викликача), а файли прибраних і замінених блоків видаляються лише після коміту, тож блок у
     * базі ніколи не посилається на вже видалений файл.
     *
     * @param  Closure(): Page  $savePage
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<int>  $loadedBlockIds
     */
    private function saveWithBlocks(Closure $savePage, array $blocks, array $loadedBlockIds = []): Page
    {
        // Номери від 0: індекс стає sort_order, а ключ із підробленого запиту може бути не числом
        $blocks = array_values(array_filter($blocks, fn (array $block): bool => ! $this->isBlankNewBlock($block)));

        return DB::transaction(function () use ($savePage, $blocks, $loadedBlockIds): Page {
            $storedFiles = [];

            DB::afterRollBack(function () use (&$storedFiles): void {
                $this->deleteBlockFiles($storedFiles);
            });

            foreach ($blocks as $index => $block) {
                if (($block['file'] ?? null) instanceof UploadedFile) {
                    $storedFiles[$index] = $this->storeBlockFile($block['file']);
                }
            }

            $page = $savePage();
            $obsoleteFiles = $this->syncBlocks($page, $blocks, $storedFiles, $loadedBlockIds);

            DB::afterCommit(fn () => $this->deleteBlockFiles($obsoleteFiles));
            $this->contentChanged();

            return $page;
        });
    }

    /**
     * Новий блок без назви, тексту, фото й файлу: форма завжди показує хоча б один блок, і незаповнений не зберігається.
     * Порожній редактор надсилає розмітку на кшталт <p><br></p>, а відео — це <iframe> чи <video> (посилання на файл) без тексту.
     *
     * @param  array<string, mixed>  $block
     */
    private function isBlankNewBlock(array $block): bool
    {
        return empty($block['id'])
            && blank($block['title'] ?? null)
            && HtmlText::toPlain($block['text'] ?? null, '<iframe><video><img>') === ''
            && ! (($block['file'] ?? null) instanceof UploadedFile);
    }

    /**
     * Синхронізує блоки сторінки з надісланими: блок з id цієї сторінки оновлюється на місці (зберігає created_at
     * і uuid, тож дата на сайті — це дата створення блоку), блок без id або з чужим id створюється, а блоки, з
     * якими форму відкрили ($loadedBlockIds), але яких немає серед надісланих, видаляються. Файл наявного блоку
     * береться з бази; новий upload (уже збережений, $storedFiles за індексом блоку) замінює його.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<int, string>  $storedFiles
     * @param  list<int>  $loadedBlockIds
     * @return list<string> файли, які треба видалити з диска після збереження
     */
    private function syncBlocks(Page $page, array $blocks, array $storedFiles, array $loadedBlockIds): array
    {
        $obsoleteFiles = [];

        $existingBlocks = $this->pageRepository->blocksOf($page)->keyBy('id');
        // До видалення блоків: разом з блоком зникають і його зв'язки з фото
        $previousImageIds = $this->imageService->pageImageIds($page);

        $submittedIds = collect($blocks)
            ->pluck('id')
            ->filter()
            ->map(fn (mixed $id) => (int) $id)
            ->all();

        foreach ($existingBlocks as $id => $existingBlock) {
            if (in_array($id, $loadedBlockIds, true) && ! in_array($id, $submittedIds, true)) {
                $obsoleteFiles[] = $existingBlock->file;
                $this->pageRepository->deleteBlock($existingBlock);
            }
        }

        foreach ($blocks as $index => $block) {
            $existingBlock = isset($block['id']) ? $existingBlocks->get((int) $block['id']) : null;
            $storedFile = $storedFiles[$index] ?? null;

            $attributes = [
                'title' => $block['title'] ?? null,
                'text' => $this->imageService->withRelativeImageUrls($block['text'] ?? null),
                'publish' => (bool) ($block['publish'] ?? false),
                'sort_order' => $block['sort_order'] ?? $index,
            ];

            if ($existingBlock === null) {
                $attributes['file'] = $storedFile;

                $this->imageService->syncBlockImages($this->pageRepository->createBlock($page, $attributes));

                continue;
            }

            if ($storedFile !== null) {
                $obsoleteFiles[] = $existingBlock->file;
                $attributes['file'] = $storedFile;
            }

            $this->imageService->syncBlockImages($this->pageRepository->updateBlock($existingBlock, $attributes));
        }

        // Після всіх блоків: фото, перенесене з одного блоку в інший, лишається
        $this->imageService->deleteUnused($previousImageIds);

        return array_values(array_filter($obsoleteFiles));
    }

    /**
     * Зберігає документ блоку під випадковим іменем з розширенням із білого списку. Розширення, угадане за вмістом
     * (store()/hashName()), не підходить: HTML чи SVG з підставленим .pdf лягли б як .html/.svg і відкривались би
     * на домені сайту, а docx/xlsx — як .zip.
     */
    private function storeBlockFile(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (DocumentExtension::tryFrom($extension) === null) {
            throw new InvalidArgumentException("Недопустиме розширення документа блоку: {$extension}");
        }

        $path = $file->storeAs(self::BLOCK_FILES_DIRECTORY, Str::random(40).'.'.$extension, 'public');

        // Диск не кидає винятків (throw => false), а блок не має посилатися на файл, якого немає
        if ($path === false) {
            throw new RuntimeException('Не вдалося зберегти документ блоку');
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteBlockFiles(array $paths): void
    {
        Storage::disk('public')->delete($paths);
    }
}
