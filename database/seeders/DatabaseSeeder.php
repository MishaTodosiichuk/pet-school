<?php

namespace Database\Seeders;

use App\Services\Cache\PublicContentCacheInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(PublicContentCacheInterface $contentCache): void
    {
        $this->call([
            UserSeeder::class,
            ImageSeeder::class,
            NewsSeeder::class,
            ImageNewsSeeder::class,
            PhotoGallerySeeder::class,
            ContactSeeder::class,
        ]);

        // Сидери пишуть у базу повз сервіси
        $contentCache->flush();
    }
}
