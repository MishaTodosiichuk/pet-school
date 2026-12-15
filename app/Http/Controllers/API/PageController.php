<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuWithPageInfoResource;
use App\Services\Menu\MenuServiceInterface;

class PageController extends Controller
{
    public function getPageInfoBySlug(string $slug, MenuServiceInterface $menuService): array
    {
        return (new MenuWithPageInfoResource($menuService->getWithPublishedPageBySlug($slug)))->resolve();
    }
}
