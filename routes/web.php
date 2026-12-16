<?php

use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/admin/web.php';

// Сторінки публічної частини рендерить Vue (resources/js/modules/*/routes): Laravel віддає оболонку SPA.
// Список має збігатися з маршрутами Vue Router.
Route::get('/', [SpaController::class, 'show']);
Route::get('/news', [SpaController::class, 'show']);
Route::get('/news/{slug}', [SpaController::class, 'news']);
Route::get('/gallery', [SpaController::class, 'show']);
Route::get('/contacts', [SpaController::class, 'show']);
Route::get('/page/{slug}', [SpaController::class, 'page']);

// Невідома адреса: та сама оболонка (Vue покаже сторінку 404), але зі статусом 404, щоб пошуковики не індексували
// її як справжню сторінку
Route::fallback([SpaController::class, 'notFound']);
