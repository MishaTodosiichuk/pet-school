<?php

use App\Services\Cache\PublicContentCacheInterface;
use App\Services\Feedback\FeedbackServiceInterface;
use App\Services\Image\ImageServiceInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Запускається під час кожного деплою: зменшені WebP-копії й розміри для зображень, яким їх бракує.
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

// Запускається під час кожного деплою: фото, додані в текст блоку, якщо форму так і не зберегли
Artisan::command('images:prune-unused', function (ImageServiceInterface $imageService) {
    $this->info('Видалено невикористаних фото: '.$imageService->pruneUnusedEditorImages());
})->purpose('Delete photos uploaded in the page editor that were never saved');

// Запускається під час кожного деплою й після змін у базі повз адмінку: новий код може читати з кешу інші поля.
// cache:clear не підходить: скинув би й позначки «новину вже переглянуто»
Artisan::command('content-cache:flush', function (PublicContentCacheInterface $contentCache) {
    $contentCache->flush();
    $this->info('Кеш вмісту сайту скинуто.');
})->purpose('Flush cached public site content');

// Запускається під час кожного деплою: драйвер database прибирає прострочений рядок, лише коли його ключ читають знову,
// тож ключі переглядів новин і обмежень частоти накопичувалися б. cache:clear не підходить: скинув би й чинні ключі
Artisan::command('cache:prune-expired', function () {
    $deleted = DB::connection(config('cache.stores.database.connection'))
        ->table(config('cache.stores.database.table'))
        ->where('expiration', '<=', now()->getTimestamp())
        ->delete();

    $this->info("Прибрано прострочених записів кешу: {$deleted}");
})->purpose('Delete expired rows of the database cache store');
