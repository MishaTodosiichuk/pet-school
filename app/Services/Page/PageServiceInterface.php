<?php

declare(strict_types=1);

namespace App\Services\Page;

use App\Data\OptionData;
use App\Data\PageData;
use App\Models\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PageServiceInterface
{
    /**
     * Розширення документів, які можна прикріпити до блоку. Файл зберігається саме з таким розширенням, а не з
     * угаданим за вмістом: docx/xlsx PHP часто розпізнає як application/zip.
     */
    public const BLOCK_FILE_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    /**
     * Найбільший розмір одного документа блоку, КБ.
     */
    public const BLOCK_FILE_MAX_KILOBYTES = 10240;

    /**
     * Фактичні MIME-типи цих документів за вмістом (finfo): pdf, doc/xls (зокрема контейнер CDFV2), docx/xlsx
     * (application/zip — так часто розпізнаються справжні docx/xlsx). HTML, SVG і PHP сюди не входять.
     */
    public const BLOCK_FILE_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.ms-excel',
        'application/vnd.ms-office',
        'application/CDFV2',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ];

    /**
     * @return LengthAwarePaginator<int, PageData>
     */
    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator;

    /**
     * Сторінка з усіма її блоками (для форми редагування).
     */
    public function show(Page $page): PageData;

    /**
     * Створює сторінку з динамічними блоками (дані блоків — як у формі: title, text, publish, sort_order, file).
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    public function create(PageData $data, array $blocks = []): PageData;

    /**
     * Оновлює сторінку та її блоки: блок з id цієї сторінки оновлюється на місці (created_at і uuid не змінюються),
     * блок без id створюється, а прибрані блоки видаляються; файли прибраних або замінених блоків видаляються з диска.
     * Прибраний — той, що є в $loadedBlockIds (з ним форму відкрили), але не серед надісланих: блок, доданий тим часом
     * в іншій вкладці чи іншим адміном, лишається.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<int>  $loadedBlockIds
     */
    public function update(Page $page, PageData $data, array $blocks = [], array $loadedBlockIds = []): PageData;

    public function delete(Page $page): void;

    /**
     * Повертає видалений запис зі списку «Видалені» в адмінці.
     */
    public function restore(Page $page): void;

    /**
     * Сторінки, які можна прив'язати до пункту меню. Поточна сторінка пункту ($currentPageId), якщо вона в кошику,
     * додається першою з позначкою «видалена»: форма не втрачає значення, а валідація його відхиляє.
     *
     * @return Collection<int, OptionData>
     */
    public function getOptions(?int $currentPageId = null): Collection;

    /**
     * Збережені тексти блоків сторінки за id блоку.
     *
     * @return array<int, string|null>
     */
    public function getBlockTexts(Page $page): array;

    /**
     * Id сторінки, якщо вона існує (не видалена), інакше null.
     */
    public function findExistingId(?int $pageId): ?int;
}
