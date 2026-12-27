<?php

namespace Database\Seeders;

use App\Enums\GalleryKey;
use App\Models\Image;
use App\Models\PhotoGallery;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PhotoGallerySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // truncate() не видаляє зв'язків із зображеннями: нові записи з тими самими id отримали б і старі фото
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::table('photo_galleries_image')->truncate();
            PhotoGallery::truncate();
        });

        $mainSlider = PhotoGallery::factory()->create([
            'title' => 'Головний слайдер',
            'key' => GalleryKey::MainSlider->value,
            'publish' => true,
        ]);

        $pageSlider = PhotoGallery::factory()->create([
            'title' => 'Слайдер на сторінці галерея',
            'key' => GalleryKey::PageGallery->value,
            'publish' => true,
        ]);

        $mainImages = Image::factory()->count(5)->create();
        $mainSlider->images()->attach($mainImages->pluck('id')->toArray());

        $pageImages = Image::factory()->count(12)->create();
        $pageSlider->images()->attach($pageImages->pluck('id')->toArray());
    }
}
