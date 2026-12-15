<?php

declare(strict_types=1);

namespace App\Services\Page;

use App\Data\MenuData;
use App\Data\PageData;
use App\Models\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

interface PageServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, PageData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * Сторінка з усіма її блоками (для форми редагування).
     *
     * @return PageData
     */
    public function show(Page $page): Data;

    /**
     * Створює сторінку з динамічними блоками (дані блоків — як у формі: title, text, publish, sort_order, file).
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return PageData
     */
    public function create(PageData $data, array $blocks = []): Data;

    /**
     * Оновлює сторінку та її блоки: блок з id цієї сторінки оновлюється на місці (created_at і uuid не змінюються),
     * блок без id створюється, а прибрані блоки видаляються; файли прибраних або замінених блоків видаляються з диска.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return PageData
     */
    public function update(Page $page, PageData $data, array $blocks = []): Data;

    public function delete(Page $page): void;

    /**
     * Пункт меню за слагом з його сторінкою й опублікованими блоками для сайту; 404, якщо пункту немає.
     */
    public function getInfoByMenuSlug(string $slug): MenuData;
}
