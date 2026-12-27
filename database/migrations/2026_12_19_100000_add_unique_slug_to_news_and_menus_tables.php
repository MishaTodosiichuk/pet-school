<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Сайт шукає новину й пункт меню за slug, тож другий запис з тим самим slug недосяжний. Унікальність досі трималась
 * лише на перевірці перед вставкою, і два одночасні збереження могли дати дублікат. Індекс до того ж прибирає повний
 * перегляд таблиці на кожному публічному запиті за slug.
 *
 * Наявні дублікати перейменовуються до створення індексу: slug лишається за записом, який зараз і відкриває сайт
 * (не видалений, опублікований, з найменшим id), решта отримує суфікс -2, -3, … за схемою GeneratesSlugFromTitle.
 * Видалені (soft delete) записи теж займають slug, як і в slugExists(). Порожній slug (давала назва без літер і цифр, як «!!!») спершу
 * замінюється випадковим, як у GeneratesSlugFromTitle: запис із ним недосяжний, а дублікати отримали б «-2», «-3».
 * Кожен крок можна безпечно повторити.
 */
return new class extends Migration
{
    private const TABLES = ['news', 'menus'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasIndex($table, ['slug'], 'unique')) {
                continue;
            }

            $this->replaceEmptySlugs($table);
            $this->renameDuplicateSlugs($table);

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unique('slug');
            });
        }
    }

    /**
     * Перейменовані дублікати не повертаються: старі slug вели на один і той самий запис.
     */
    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasIndex($table, ['slug'], 'unique')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropUnique(['slug']);
                });
            }
        }
    }

    private function replaceEmptySlugs(string $table): void
    {
        foreach (DB::table($table)->where('slug', '')->orderBy('id')->pluck('id') as $id) {
            do {
                $slug = Str::lower(Str::random(8));
            } while (DB::table($table)->where('slug', $slug)->exists());

            DB::table($table)->where('id', $id)->update(['slug' => $slug]);
        }
    }

    private function renameDuplicateSlugs(string $table): void
    {
        $duplicateSlugs = DB::table($table)
            ->select('slug')
            ->groupBy('slug')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('slug');

        foreach ($duplicateSlugs as $slug) {
            // Першим — запис, чию адресу не можна зламати: видалені й зняті з публікації сайт не показує
            $ids = DB::table($table)
                ->where('slug', $slug)
                ->orderByRaw('deleted_at IS NOT NULL')
                ->orderByDesc('publish')
                ->orderBy('id')
                ->pluck('id');

            foreach ($ids->slice(1) as $id) {
                $suffix = 2;

                while (DB::table($table)->where('slug', "{$slug}-{$suffix}")->exists()) {
                    $suffix++;
                }

                DB::table($table)->where('id', $id)->update(['slug' => "{$slug}-{$suffix}"]);
            }
        }
    }
};
