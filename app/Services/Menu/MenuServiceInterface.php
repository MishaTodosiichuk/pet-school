<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Data\MenuData;
use App\Data\OptionData;
use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MenuServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, MenuData>
     */
    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator;

    public function show(Menu $menu): MenuData;

    public function create(MenuData $data): MenuData;

    public function update(Menu $menu, MenuData $data): MenuData;

    /**
     * Видаляє пункт разом з дочірніми.
     */
    public function delete(Menu $menu): void;

    /**
     * Повертає видалений пункт зі списку «Видалені» в адмінці разом з дочірніми, видаленими водночас із ним.
     */
    public function restore(Menu $menu): void;

    /**
     * Чи лишиться видалений пункт після відновлення на одному з двох рівнів меню: він верхнього рівня або його батько
     * не видалений і сам верхнього рівня.
     */
    public function canBeRestored(Menu $menu): bool;

    public function setPublished(Menu $menu, bool $publish): void;

    /**
     * Дерево меню для сайту: опубліковані пункти верхнього рівня з опублікованими дочірніми.
     *
     * @return Collection<int, MenuData>
     */
    public function getPublishedTree(): Collection;

    /**
     * Можливі батьківські пункти для форми. Сайт показує лише два рівні меню, тож батьком може бути тільки пункт
     * верхнього рівня, крім того, що редагується; пункт із дочірніми батька не має (порожній список). Поточний батько
     * ($currentParentId), якого серед них немає, додається першим із позначкою «недоступний»: форма не втрачає
     * значення, а валідація його відхиляє.
     *
     * @return Collection<int, OptionData>
     */
    public function getParentOptions(?int $exceptMenuId = null, ?int $currentParentId = null): Collection;

    /**
     * Чи є в пункту меню (не видалені) дочірні пункти: такий пункт не може стати дочірнім.
     */
    public function hasChildren(int $menuId): bool;

    /**
     * Опублікований пункт меню за слагом з його сторінкою й опублікованими блоками для сайту; 404, якщо пункту немає
     * або його знято з публікації.
     */
    public function getWithPublishedPageBySlug(string $slug): MenuData;

    /**
     * Чи є опублікований пункт меню з таким slug (для статусу 404 сторінки сайту).
     */
    public function hasPublishedSlug(string $slug): bool;
}
