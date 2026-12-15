<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Data\MenuData;
use App\Data\OptionData;
use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

interface MenuServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, MenuData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * @return MenuData
     */
    public function show(Menu $menu): Data;

    /**
     * @return MenuData
     */
    public function create(MenuData $data): Data;

    /**
     * @return MenuData
     */
    public function update(Menu $menu, MenuData $data): Data;

    public function delete(Menu $menu): void;

    public function setPublished(Menu $menu, bool $publish): void;

    /**
     * Дерево меню для сайту: опубліковані пункти верхнього рівня з опублікованими дочірніми.
     *
     * @return Collection<int, MenuData>
     */
    public function getPublishedTree(): Collection;

    /**
     * Можливі батьківські пункти для форми (без самого пункту, що редагується).
     *
     * @return Collection<int, OptionData>
     */
    public function getParentOptions(?int $exceptMenuId = null): Collection;

    /**
     * Сторінки, які можна прив'язати до пункту меню.
     *
     * @return Collection<int, OptionData>
     */
    public function getPageOptions(): Collection;

    /**
     * Id прив'язаної сторінки, якщо вона існує (не видалена), інакше null.
     */
    public function findLinkedPageId(Menu $menu): ?int;
}
