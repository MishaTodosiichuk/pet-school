<?php

use App\Services\Feedback\FeedbackServiceInterface;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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
    if (! function_exists('exif_read_data')) {
        $this->error('Потрібне розширення PHP exif: без нього фото з телефона втратять поворот.');

        return 1;
    }

    $this->info('Очищено зображень: '.$imageService->stripStoredMetadata());

    return 0;
})->purpose('Remove EXIF, XMP and IPTC metadata from uploaded images');

// Запускається під час кожного деплою: планувальника на сервері немає
Artisan::command('feedback:prune', function (FeedbackServiceInterface $feedbackService) {
    $this->info('Остаточно видалено повідомлень: '.$feedbackService->pruneDeleted());
})->purpose('Permanently delete feedback that has been in the trash longer than the retention period');

// Запускається під час кожного деплою: драйвер database прибирає прострочений рядок, лише коли його ключ читають знову,
// тож ключі переглядів новин і обмежень частоти накопичувалися б. cache:clear не підходить: скинув би й чинні ключі
Artisan::command('cache:prune-expired', function () {
    $deleted = DB::connection(config('cache.stores.database.connection'))
        ->table(config('cache.stores.database.table'))
        ->where('expiration', '<=', now()->getTimestamp())
        ->delete();

    $this->info("Прибрано прострочених записів кешу: {$deleted}");
})->purpose('Delete expired rows of the database cache store');
