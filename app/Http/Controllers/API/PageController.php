<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuWithPageInfoResource;
use App\Services\Page\PageServiceInterface;

class PageController extends Controller
{
    public function getPageInfoBySlug(string $slug, PageServiceInterface $pageService): array
    {
        return (new MenuWithPageInfoResource($pageService->getInfoByMenuSlug($slug)))->resolve();
    }
}
