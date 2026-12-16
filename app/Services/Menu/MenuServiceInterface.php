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
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    public function show(Menu $menu): MenuData;

    public function create(MenuData $data): MenuData;

    public function update(Menu $menu, MenuData $data): MenuData;

    public function delete(Menu $menu): void;

    public function setPublished(Menu $menu, bool $publish): void;

    /**
     * Дерево меню для сайту: опубліковані пункти верхнього рівня з опублікованими дочірніми.
     *
     * @return Collection<int, MenuData>
     */
    public function getPublishedTree(): Collection;

    /**
     * Можливі батьківські пункти для форми: без пункту, що редагується, і його нащадків — інакше дерево зациклиться.
     *
     * @return Collection<int, OptionData>
     */
    public function getParentOptions(?int $exceptMenuId = null): Collection;

    /**
     * Id пункту меню та всіх його нащадків: жоден із них не може стати батьком цього пункту.
     *
     * @return list<int>
     */
    public function getSubtreeIds(int $menuId): array;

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
