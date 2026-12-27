<?php

use App\Http\Controllers\API\ContactController;
use App\Http\Controllers\API\ImageController;
use App\Http\Controllers\API\MenuController;
use App\Http\Controllers\API\NewsController;
use App\Http\Controllers\API\PageController;
use App\Http\Controllers\API\PhotoGalleryController;
use App\Http\Controllers\API\StoreFeedbackController;
use Illuminate\Support\Facades\Route;

Route::get('menu', [MenuController::class, 'getMenu'])->name('get-menu');

Route::get('news', [NewsController::class, 'index'])->name('get.index.news');
Route::get('news-show-single/{slug}', [NewsController::class, 'show'])->name('get.show.news');

// Публічні POST обмежено за частотою з однієї IP: група api в Laravel 11+ цього не робить. Третій параметр throttle —
// власний лічильник маршруту: без нього перегляди новин вичерпували б ліміт форми зворотного зв'язку
Route::post('news/{news:slug}/views', [NewsController::class, 'incrementViews'])
    ->middleware('throttle:60,1,news-views');

Route::get('main-gallery', [PhotoGalleryController::class, 'getMainGallery'])->name('get-main-gallery');

Route::get('page-gallery', [PhotoGalleryController::class, 'getPageGallery'])->name('get-page-gallery');

Route::get('get-contact-info', [ContactController::class, 'getContact'])->name('get-contact-info');

Route::get('random-images', [ImageController::class, 'getRandomImage'])->name('get-random-images');

Route::post('contact-feedback', [StoreFeedbackController::class, 'storeFeedback'])
    ->middleware('throttle:5,1,contact-feedback')
    ->name('contact-feedback');

Route::get('page-info-by-slug/{slug}', [PageController::class, 'getPageInfoBySlug'])->name('get-page-info-by-slug');

// Невідомий API-маршрут: JSON 404, а не HTML-оболонка SPA з fallback у web.php (fallback-и перевіряються в порядку
// реєстрації, а api.php підключається раніше за web.php)
Route::fallback(fn () => response()->json(['message' => 'Not Found.'], 404));
