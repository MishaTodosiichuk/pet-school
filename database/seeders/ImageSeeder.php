<?php

namespace Database\Seeders;

use App\Models\Image;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImageSeeder extends Seeder
{
    public function run(): void
    {
        // truncate() не видаляє зв'язків: блоки сторінок отримали б нові зображення з тими самими id
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::table('page_block_image')->truncate();
            Image::truncate();
        });

        Image::factory()->count(50)->create();
    }
}
