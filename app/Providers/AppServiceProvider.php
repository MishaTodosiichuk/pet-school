<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Cache\PublicContentCache;
use App\Services\Cache\PublicContentCacheInterface;
use App\Services\Contact\ContactService;
use App\Services\Contact\ContactServiceInterface;
use App\Services\Feedback\FeedbackService;
use App\Services\Feedback\FeedbackServiceInterface;
use App\Services\Image\ImageService;
use App\Services\Image\ImageServiceInterface;
use App\Services\Menu\MenuService;
use App\Services\Menu\MenuServiceInterface;
use App\Services\News\NewsService;
use App\Services\News\NewsServiceInterface;
use App\Services\Page\PageService;
use App\Services\Page\PageServiceInterface;
use App\Services\PhotoGallery\PhotoGalleryService;
use App\Services\PhotoGallery\PhotoGalleryServiceInterface;
use App\View\Composers\AdminSidebarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ContactServiceInterface::class, ContactService::class);
        $this->app->singleton(FeedbackServiceInterface::class, FeedbackService::class);
        $this->app->singleton(ImageServiceInterface::class, ImageService::class);
        $this->app->singleton(MenuServiceInterface::class, MenuService::class);
        $this->app->singleton(NewsServiceInterface::class, NewsService::class);
        $this->app->singleton(PhotoGalleryServiceInterface::class, PhotoGalleryService::class);
        $this->app->singleton(PageServiceInterface::class, PageService::class);
        $this->app->singleton(PublicContentCacheInterface::class, PublicContentCache::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        View::composer(['admin.includes.sidebar', 'admin.pages.index'], AdminSidebarComposer::class);
    }
}
