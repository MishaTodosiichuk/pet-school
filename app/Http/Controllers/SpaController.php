<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Menu\MenuServiceInterface;
use App\Services\News\NewsServiceInterface;
use Illuminate\Http\Response;

/**
 * Оболонка SPA публічної частини: сторінки рендерить Vue, а сервер лише віддає welcome з правильним статусом.
 * Для адрес із slug статус 404, якщо такого опублікованого запису немає, щоб пошуковики не індексували порожні сторінки
 * (Vue однаково покаже свою сторінку 404).
 */
class SpaController extends Controller
{
    public function show(): Response
    {
        return $this->shell(true);
    }

    public function news(string $slug, NewsServiceInterface $newsService): Response
    {
        return $this->shell($newsService->hasPublishedSlug($slug));
    }

    public function page(string $slug, MenuServiceInterface $menuService): Response
    {
        return $this->shell($menuService->hasPublishedSlug($slug));
    }

    public function notFound(): Response
    {
        return $this->shell(false);
    }

    private function shell(bool $found): Response
    {
        return response()->view('welcome', [], $found ? 200 : 404);
    }
}
