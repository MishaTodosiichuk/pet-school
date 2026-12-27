<?php

namespace Tests\Feature\Seeders;

use App\Models\Image;
use App\Models\Page;
use App\Models\PageBlock;
use Database\Seeders\ImageSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class ImageSeederTest extends TestCase
{
    // Не RefreshDatabase: у його транзакції SQLite не вимикає зовнішніх ключів, і зв'язки зникали б каскадом, чого під
    // час справжнього запуску сидера не буває
    use DatabaseMigrations;

    public function test_page_blocks_do_not_get_new_images_with_the_same_ids(): void
    {
        $block = PageBlock::factory()->create(['page_id' => Page::factory()->create()->id]);
        $block->images()->attach(Image::factory()->create());

        $this->seed(ImageSeeder::class);

        $this->assertModelExists($block);
        $this->assertDatabaseCount('images', 50);
        $this->assertDatabaseCount('page_block_image', 0);
    }
}
