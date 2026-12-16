<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Менша WebP-копія (до 720px завширшки) для srcset: картки новин і сітка фото на більшості екранів не потребують
 * прев'ю 1024px. Для вже завантажених зображень копію створює команда images:optimize.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->string('thumb_small_url', 255)->nullable()->after('thumb_url');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn('thumb_small_url');
        });
    }
};
