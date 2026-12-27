<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Коли images:optimize не зміг створити копії (пошкоджений оригінал, збій GD). Без позначки таке зображення знову
 * оброблялося б і звітувалося на кожному деплої; повторити обробку можна командою images:optimize --retry-failed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->timestamp('thumbs_failed_at')->nullable()->after('thumb_small_width');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn('thumbs_failed_at');
        });
    }
};
