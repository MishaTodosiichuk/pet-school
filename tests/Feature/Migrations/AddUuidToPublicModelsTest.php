<?php

namespace Tests\Feature\Migrations;

use App\Models\Image;
use App\Models\News;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AddUuidToPublicModelsTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_15_100000_add_uuid_to_public_models.php');
    }

    public function test_up_fills_uuid_for_existing_rows_and_moves_uploads_from_id_folders(): void
    {
        Storage::fake('public');
        $migration = $this->migration();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('news', 'uuid'));

        $newsId = DB::table('news')->insertGetId([
            'title' => 'Стара новина', 'slug' => 'stara-novyna', 'description' => 'Опис', 'publish' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Storage::disk('public')->put("uploads/news/{$newsId}/photo.jpg", 'image');
        $imageId = DB::table('images')->insertGetId([
            'url' => "http://localhost/storage/uploads/news/{$newsId}/photo.jpg", 'disk' => 'public',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalImageId = DB::table('images')->insertGetId([
            'url' => 'https://picsum.photos/seed/x/800/600', 'disk' => 'public',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $uuid = News::query()->findOrFail($newsId)->uuid;
        $this->assertTrue(Str::isUuid($uuid));

        $this->assertSame(
            "http://localhost/storage/uploads/news/{$uuid}/photo.jpg",
            Image::query()->findOrFail($imageId)->url
        );
        Storage::disk('public')->assertExists("uploads/news/{$uuid}/photo.jpg");
        Storage::disk('public')->assertMissing("uploads/news/{$newsId}");
        $this->assertSame('https://picsum.photos/seed/x/800/600', Image::query()->findOrFail($externalImageId)->url);
    }

    public function test_down_moves_uploads_back_to_id_folders(): void
    {
        Storage::fake('public');
        $news = News::factory()->create();
        Storage::disk('public')->put("uploads/news/{$news->uuid}/photo.jpg", 'image');
        $image = Image::factory()->create(['url' => "/storage/uploads/news/{$news->uuid}/photo.jpg"]);

        $this->migration()->down();

        $this->assertSame("/storage/uploads/news/{$news->id}/photo.jpg", DB::table('images')->where('id', $image->id)->value('url'));
        Storage::disk('public')->assertExists("uploads/news/{$news->id}/photo.jpg");
        $this->assertFalse(Schema::hasColumn('news', 'uuid'));

        $this->migration()->up();
    }

    public function test_new_records_get_uuid_and_keep_integer_id(): void
    {
        $news = News::factory()->create();

        $this->assertIsInt($news->id);
        $this->assertTrue(Str::isUuid($news->uuid));
        $this->assertTrue($news->getIncrementing());
    }

    public function test_up_on_migrated_database_changes_nothing(): void
    {
        Storage::fake('public');
        $news = News::factory()->create();
        Storage::disk('public')->put("uploads/news/{$news->uuid}/photo.jpg", 'image');
        $image = Image::factory()->create(['url' => "/storage/uploads/news/{$news->uuid}/photo.jpg"]);

        $this->migration()->up();

        $this->assertSame($news->uuid, $news->fresh()->uuid);
        $this->assertSame("/storage/uploads/news/{$news->uuid}/photo.jpg", $image->fresh()->url);
        Storage::disk('public')->assertExists("uploads/news/{$news->uuid}/photo.jpg");
        $this->assertTrue(Schema::hasIndex('news', ['uuid'], 'unique'));
    }

    public function test_up_finishes_after_a_run_that_failed_halfway(): void
    {
        Storage::fake('public');
        $migration = $this->migration();
        $migration->down();

        $newsId = DB::table('news')->insertGetId([
            'title' => 'Новина', 'slug' => 'novyna', 'description' => 'Опис', 'publish' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $galleryId = DB::table('photo_galleries')->insertGetId([
            'title' => 'Галерея', 'key' => 'main_slider', 'publish' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Попередній запуск: колонка лише в news, uuid уже видано, файл перенесено, але URL оновити не встиг
        Schema::table('news', fn ($table) => $table->uuid('uuid')->nullable()->after('id'));
        $uuid = (string) Str::uuid7();
        DB::table('news')->where('id', $newsId)->update(['uuid' => $uuid]);
        Storage::disk('public')->put("uploads/news/{$uuid}/photo.jpg", 'image');
        $imageId = DB::table('images')->insertGetId([
            'url' => "/storage/uploads/news/{$newsId}/photo.jpg", 'disk' => 'public',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $this->assertSame($uuid, DB::table('news')->where('id', $newsId)->value('uuid'));
        $this->assertTrue(Str::isUuid(DB::table('photo_galleries')->where('id', $galleryId)->value('uuid')));
        $this->assertSame("/storage/uploads/news/{$uuid}/photo.jpg", DB::table('images')->where('id', $imageId)->value('url'));
        Storage::disk('public')->assertExists("uploads/news/{$uuid}/photo.jpg");
        foreach (['news', 'photo_galleries', 'page_blocks'] as $table) {
            $this->assertTrue(Schema::hasIndex($table, ['uuid'], 'unique'), $table);
        }
    }

    public function test_rerun_does_not_treat_uuid_folder_as_id_of_another_record(): void
    {
        Storage::fake('public');
        // MySQL порівнює 19 = '0190…' як істину (числовий префікс рядка), тож без перевірки на цифри файли новини
        // з UUID-текою переїхали б у теку новини з id 19
        News::factory()->create(['id' => 19]);
        $news = News::factory()->create(['uuid' => '01900000-0000-7000-8000-000000000000']);
        Storage::disk('public')->put("uploads/news/{$news->uuid}/photo.jpg", 'image');
        $image = Image::factory()->create(['url' => "/storage/uploads/news/{$news->uuid}/photo.jpg"]);

        $this->migration()->up();

        $this->assertSame("/storage/uploads/news/{$news->uuid}/photo.jpg", $image->fresh()->url);
        Storage::disk('public')->assertExists("uploads/news/{$news->uuid}/photo.jpg");
    }
}
