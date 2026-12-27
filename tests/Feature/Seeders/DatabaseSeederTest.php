<?php

namespace Tests\Feature\Seeders;

use App\Models\News;
use App\Models\PhotoGallery;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_works_on_sqlite_and_can_be_run_again(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'admin@admin.com')->count());
        $this->assertSame(20, News::query()->count());
        $this->assertSame(['main_slider', 'page_gallery'], PhotoGallery::query()->orderBy('key')->pluck('key')->all());
    }
}
