<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Managers\BaseIntegrateManager;
use Illuminate\Contracts\Container\Container;
use Illuminate\View\View;

/**
 * Пункти бічного меню адмінки: по одному на модуль з config('admin.modules'), налаштування бере менеджер модуля.
 */
class AdminSidebarComposer
{
    public function __construct(private readonly Container $container) {}

    public function compose(View $view): void
    {
        $view->with('sidebarMenu', array_map(
            fn (string $managerClass): array => $this->manager($managerClass)->getNavigationConfig(),
            config('admin.modules', [])
        ));
    }

    /**
     * @param  class-string<BaseIntegrateManager>  $managerClass
     */
    private function manager(string $managerClass): BaseIntegrateManager
    {
        return $this->container->make($managerClass);
    }
}
