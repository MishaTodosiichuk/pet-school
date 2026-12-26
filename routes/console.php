<?php

use App\Services\Image\ImageServiceInterface;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Разовий запуск після деплою: зменшені WebP-копії й розміри для зображень, завантажених до появи thumb_url.
// Повторний запуск безпечний — обробляє лише зображення без копії. Зображення, обробка яких уже впала, пропускаються;
// --retry-failed обробляє й їх (наприклад, після заміни пошкодженого файлу)
Artisan::command('images:optimize {--retry-failed}', function (ImageServiceInterface $imageService) {
    $this->info('Оброблено зображень: '.$imageService->optimizeStoredImages((bool) $this->option('retry-failed')));
})->purpose('Create WebP thumbnails and store dimensions for uploaded images');
