<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // truncate() не видаляє зв'язків із зображеннями: нові записи з тими самими id отримали б і старі фото
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::table('image_news')->truncate();
            News::truncate();
        });

        News::factory()->count(20)->create();
    }
}
