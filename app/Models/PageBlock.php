<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PageBlock extends Model
{
    use HasFactory, HasUuids;

    /**
     * UUID — публічний ідентифікатор для сайту; автоінкрементний id лишається ключем для адмінки та зв'язків.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $table = 'page_blocks';

    protected $fillable = [
        'page_id',
        'title',
        'text',
        'file',
        'publish',
        'sort_order',
    ];

    protected $casts = [
        'publish' => 'boolean',
    ];

    public function scopePublished($query)
    {
        return $query->where('publish', 1);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * Фото, вставлені в текст блоку.
     */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class, 'page_block_image');
    }
}
