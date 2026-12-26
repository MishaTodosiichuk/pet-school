<?php

namespace Tests\Feature\Migrations;

use App\Models\Menu;
use App\Models\News;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddUniqueSlugToNewsAndMenusTablesTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_19_100000_add_unique_slug_to_news_and_menus_tables.php');
    }

    public function test_up_renames_duplicate_slugs_keeping_the_oldest_record_and_adds_unique_index(): void
    {
        $migration = $this->migration();
        $migration->down();

        $this->assertFalse(Schema::hasIndex('menus', ['slug'], 'unique'));

        $first = Menu::factory()->create(['slug' => 'dokumenty']);
        $second = Menu::factory()->create(['slug' => 'dokumenty']);
        $third = Menu::factory()->create(['slug' => 'dokumenty']);
        // Суфікс -2 уже зайнятий видаленим пунктом: дублікат отримує наступний вільний
        Menu::factory()->create(['slug' => 'dokumenty-2'])->delete();
        $firstNews = News::factory()->create(['slug' => 'novyna', 'publish' => true]);
        $secondNews = News::factory()->create(['slug' => 'novyna', 'publish' => true]);

        $migration->up();

        $this->assertSame('dokumenty', $first->fresh()->slug);
        $this->assertSame('dokumenty-3', $second->fresh()->slug);
        $this->assertSame('dokumenty-4', $third->fresh()->slug);
        $this->assertSame('novyna', $firstNews->fresh()->slug);
        $this->assertSame('novyna-2', $secondNews->fresh()->slug);
        $this->assertTrue(Schema::hasIndex('menus', ['slug'], 'unique'));
        $this->assertTrue(Schema::hasIndex('news', ['slug'], 'unique'));

        // Повторний запуск нічого не ламає
        $migration->up();
    }

    public function test_up_replaces_empty_slugs_with_random_ones_instead_of_numbered_suffixes(): void
    {
        $migration = $this->migration();
        $migration->down();

        $first = News::factory()->create(['slug' => '']);
        $second = News::factory()->create(['slug' => '']);
        $menu = Menu::factory()->create(['slug' => '']);

        $migration->up();

        foreach ([$first, $second, $menu] as $record) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]{8}$/', $record->fresh()->slug);
        }
        $this->assertNotSame($first->fresh()->slug, $second->fresh()->slug);
    }

    public function test_database_rejects_second_record_with_the_same_slug(): void
    {
        News::factory()->create(['slug' => 'novyna']);

        $this->expectException(QueryException::class);

        News::factory()->create(['slug' => 'novyna']);
    }

    public function test_up_keeps_slug_for_the_record_the_site_actually_shows(): void
    {
        $migration = $this->migration();
        $migration->down();

        $deleted = News::factory()->create(['slug' => 'sviato', 'publish' => true]);
        $deleted->delete();
        $draft = News::factory()->create(['slug' => 'sviato', 'publish' => false]);
        $live = News::factory()->create(['slug' => 'sviato', 'publish' => true]);

        $migration->up();

        $this->assertSame('sviato', $live->fresh()->slug);
        $this->assertSame('sviato-2', $draft->fresh()->slug);
        $this->assertSame('sviato-3', $deleted->fresh()->slug);
    }
}
