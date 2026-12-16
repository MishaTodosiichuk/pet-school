<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/admin/web.php';

// Сторінки публічної частини рендерить Vue (resources/js/modules/*/routes): Laravel віддає оболонку SPA.
// Список має збігатися з маршрутами Vue Router.
Route::view('/', 'welcome');
Route::view('/news', 'welcome');
Route::view('/news/{slug}', 'welcome');
Route::view('/gallery', 'welcome');
Route::view('/contacts', 'welcome');
Route::view('/page/{slug}', 'welcome');

// Невідома адреса: та сама оболонка (Vue покаже сторінку 404), але зі статусом 404, щоб пошуковики не індексували
// її як справжню сторінку
Route::fallback(fn () => response()->view('welcome', [], 404));
