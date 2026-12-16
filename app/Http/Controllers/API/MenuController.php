<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Services\Menu\MenuServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    public function getMenu(MenuServiceInterface $menuService): AnonymousResourceCollection
    {
        return MenuResource::collection($menuService->getPublishedTree());
    }
}
