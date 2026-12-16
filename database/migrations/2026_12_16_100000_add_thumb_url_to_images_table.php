<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Зменшена WebP-копія завантаженого зображення для прев'ю (картки новин, сітка фото, слайдер): оригінали до 2 МБ
 * важили на сторінці в рази більше, ніж потрібно. Для вже завантажених копії створює команда images:optimize.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->string('thumb_url', 255)->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn('thumb_url');
        });
    }
};
