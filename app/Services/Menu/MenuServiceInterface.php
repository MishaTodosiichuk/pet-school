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
     * Можливі батьківські пункти для форми (без самого пункту, що редагується).
     *
     * @return Collection<int, OptionData>
     */
    public function getParentOptions(?int $exceptMenuId = null): Collection;

    /**
     * Пункт меню за слагом з його сторінкою й опублікованими блоками для сайту; 404, якщо пункту немає.
     */
    public function getWithPublishedPageBySlug(string $slug): MenuData;
}
