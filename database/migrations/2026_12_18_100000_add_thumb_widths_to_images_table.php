<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Фактичні ширини WebP-копій для srcset: раніше фронтенд вираховував їх за скопійованими з ImageService константами.
 * Для вже завантажених зображень ширини записує команда images:optimize.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->unsignedSmallInteger('thumb_width')->nullable()->after('thumb_small_url');
            $table->unsignedSmallInteger('thumb_small_width')->nullable()->after('thumb_width');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['thumb_width', 'thumb_small_width']);
        });
    }
};
