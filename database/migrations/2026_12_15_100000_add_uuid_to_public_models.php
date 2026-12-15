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
 */
return new class extends Migration
{
    private const TABLES = ['news', 'photo_galleries', 'page_blocks'];

    /**
     * Таблиці, у теки яких ProcessesImagesTrait кладе завантажені зображення.
     */
    private const UPLOAD_TABLES = ['news', 'photo_galleries'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->uuid('uuid')->nullable()->after('id');
            });

            DB::table($table)->lazyById()->each(function (object $row) use ($table) {
                DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->uuid('uuid')->nullable(false)->change();
                $blueprint->unique('uuid');
            });
        }

        $this->moveUploads(fn (string $table, string $segment) => DB::table($table)->where('id', $segment)->value('uuid'));
    }

    public function down(): void
    {
        $this->moveUploads(fn (string $table, string $segment) => DB::table($table)->where('uuid', $segment)->value('id'));

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropUnique(['uuid']);
                $blueprint->dropColumn('uuid');
            });
        }
    }

    /**
     * Переносить файл uploads/<таблиця>/<сегмент>/<файл> у теку, яку повертає $resolveSegment, і оновлює URL зображення.
     * Зображення, файлу якого немає на диску, не змінюється: його URL і так не відкривається.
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

                if ($newSegment === null || ! $disk->exists("{$oldDirectory}/{$filename}")) {
                    return;
                }

                $newDirectory = "uploads/{$table}/{$newSegment}";
                $disk->move("{$oldDirectory}/{$filename}", "{$newDirectory}/{$filename}");

                DB::table('images')->where('id', $image->id)->update([
                    'url' => str_replace("/storage/{$oldDirectory}/", "/storage/{$newDirectory}/", $image->url),
                ]);

                if ($disk->files($oldDirectory) === []) {
                    $disk->deleteDirectory($oldDirectory);
                }
            }
        );
    }
};
