<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Публічна частина сайту не повинна бачити автоінкрементні id. UUID отримують моделі, чий ідентифікатор
 * виходить на сайт: блоки сторінки (API) і новини/галереї (теки завантажених зображень uploads/<таблиця>/<id>/).
 *
 * Міграція переносить файли на диску, а DDL у MySQL не відкочується транзакцією, тому кожен крок можна безпечно
 * повторити: після збою посередині достатньо запустити migrate ще раз. Перед деплоєм — бекап БД і
 * storage/app/public/uploads.
 */
return new class extends Migration
{
    private const TABLES = ['news', 'photo_galleries', 'page_blocks'];

    /**
     * Таблиці, у теки яких ImageService::syncImages() кладе завантажені зображення.
     */
    private const UPLOAD_TABLES = ['news', 'photo_galleries'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'uuid')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->uuid('uuid')->nullable()->after('id');
                });
            }

            DB::table($table)->whereNull('uuid')->lazyById()->each(function (object $row) use ($table) {
                DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
            });

            if (! Schema::hasIndex($table, ['uuid'], 'unique')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->uuid('uuid')->nullable(false)->change();
                    $blueprint->unique('uuid');
                });
            }
        }

        // Лише теки з числовою назвою (старі id): MySQL порівнює рядок з числом за цифровим префіксом, тож
        // UUID-тека 019b… інакше «знайшла» б новину з id 19 при повторному запуску.
        $this->moveUploads(fn (string $table, string $segment) => ctype_digit($segment)
            ? DB::table($table)->where('id', (int) $segment)->value('uuid')
            : null);
    }

    public function down(): void
    {
        if (Schema::hasColumn('news', 'uuid') && Schema::hasColumn('photo_galleries', 'uuid')) {
            $this->moveUploads(fn (string $table, string $segment) => Str::isUuid($segment)
                ? DB::table($table)->where('uuid', $segment)->value('id')
                : null);
        }

        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'uuid')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (Schema::hasIndex($table, ['uuid'], 'unique')) {
                    $blueprint->dropUnique(['uuid']);
                }

                $blueprint->dropColumn('uuid');
            });
        }
    }

    /**
     * Переносить файл uploads/<таблиця>/<сегмент>/<файл> у теку, яку повертає $resolveSegment, і оновлює URL зображення.
     * Якщо файл уже в новій теці (попередній запуск упав між переносом і оновленням URL), оновлюється лише URL.
     * Зображення, файлу якого немає ні в старій, ні в новій теці, не змінюється: його URL і так не відкривається.
     */
    private function moveUploads(callable $resolveSegment): void
    {
        $disk = Storage::disk('public');
        $tables = implode('|', self::UPLOAD_TABLES);

        DB::table('images')->where('url', 'like', '%/uploads/%')->lazyById()->each(
            function (object $image) use ($disk, $tables, $resolveSegment) {
                if (! preg_match("#/storage/(uploads/({$tables})/([^/]+))/([^/]+)$#", $image->url, $matches)) {
                    return;
                }

                [, $oldDirectory, $table, $segment, $filename] = $matches;
                $newSegment = $resolveSegment($table, $segment);

                if ($newSegment === null) {
                    return;
                }

                $newDirectory = "uploads/{$table}/{$newSegment}";

                if ($disk->exists("{$oldDirectory}/{$filename}")) {
                    $disk->move("{$oldDirectory}/{$filename}", "{$newDirectory}/{$filename}");
                } elseif (! $disk->exists("{$newDirectory}/{$filename}")) {
                    return;
                }

                DB::table('images')->where('id', $image->id)->update([
                    'url' => str_replace("/storage/{$oldDirectory}/", "/storage/{$newDirectory}/", $image->url),
                ]);

                if ($disk->directoryExists($oldDirectory) && $disk->allFiles($oldDirectory) === []) {
                    $disk->deleteDirectory($oldDirectory);
                }
            }
        );
    }
};
