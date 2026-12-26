<?php

namespace Tests\Feature\Seeders;

use App\Models\Menu;
use Database\Seeders\MenuAndPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuAndPageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_fills_menu_with_repeated_titles_and_can_be_run_again(): void
    {
        Storage::fake('public');

        $this->seed(MenuAndPageSeeder::class);
        $count = Menu::query()->count();
        $this->seed(MenuAndPageSeeder::class);

        $this->assertSame($count, Menu::query()->count());
        $this->assertSame(
            ['normativno-pravovi-dokumenti', 'normativno-pravovi-dokumenti-2'],
            Menu::query()->where('title', 'Нормативно-правові документи')->orderBy('id')->pluck('slug')->all(),
        );
        $this->assertFalse(Menu::isBroken());
        // Кожен пункт без дочірніх має сторінку
        $this->assertSame(0, Menu::query()->whereDoesntHave('children')->whereNull('page_id')->count());
    }
}
