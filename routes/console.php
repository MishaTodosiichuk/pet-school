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

// Разовий запуск на сервері: прибирає координати зйомки та інші метадані з фото, завантажених до того, як їх почали
// очищати під час завантаження. Оригінали перезаписуються, повернути метадані не можна
Artisan::command('images:strip-metadata', function (ImageServiceInterface $imageService) {
    // Без exif поворот з метаданих не прочитати: фото лишилися б повернутими набік, а сам поворот було б втрачено
    if (! extension_loaded('exif')) {
        $this->error('Потрібне розширення PHP exif: без нього фото з телефона втратять поворот.');

        return 1;
    }

    $this->info('Очищено зображень: '.$imageService->stripStoredMetadata());

    return 0;
})->purpose('Remove EXIF, XMP and IPTC metadata from uploaded images');
