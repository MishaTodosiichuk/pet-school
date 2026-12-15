<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use App\Http\Controllers\Admin\CrudActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

/**
 * Куди повернути адміна після збереження форми — за кнопкою, яку він натиснув (поле redirect_after).
 */
trait RedirectsAfterSave
{
    /**
     * @param  mixed  $action  значення redirect_after з запиту; не рядок (масив тощо) — як невідома дія
     */
    protected function redirectAfterSave(mixed $action, string $routePrefix, int $id): RedirectResponse
    {
        $action = is_string($action) ? $action : null;
        $createRoute = "{$routePrefix}.create";

        return match (true) {
            $action === CrudActions::SAVE => redirect()->route("{$routePrefix}.edit", $id),
            $action === CrudActions::SAVE_AND_NEW && Route::has($createRoute) => redirect()->route($createRoute),
            default => redirect()->route("{$routePrefix}.index"),
        };
    }
}
