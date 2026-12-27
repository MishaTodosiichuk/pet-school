<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Image extends Model
{
    use HasFactory;

    protected $table = 'images';

    protected $fillable =
        [
            'url',
            'thumb_url',
            'thumb_small_url',
            'thumb_width',
            'thumb_small_width',
            'thumbs_failed_at',
            'alt',
            'disk',
            'mime_type',
            'size',
            'width',
            'height',
        ];

    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'image_news');
    }

    public function photoGalleries(): BelongsToMany
    {
        return $this->belongsToMany(PhotoGallery::class, 'photo_galleries_image');
    }

    public function pageBlocks(): BelongsToMany
    {
        return $this->belongsToMany(PageBlock::class, 'page_block_image');
    }
}
