<?php

namespace Database\Seeders;

use App\Models\Image;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ImageSeeder extends Seeder
{
    public function run(): void
    {
        Schema::withoutForeignKeyConstraints(fn () => Image::truncate());

        Image::factory()->count(50)->create();
    }
}
