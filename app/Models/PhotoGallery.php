<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhotoGallery extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * UUID — публічний ідентифікатор для сайту; автоінкрементний id лишається ключем для адмінки та зв'язків.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $table = 'photo_galleries';

    protected $fillable = ['title', 'key', 'publish'];

    protected $casts = [
        'publish' => 'boolean',
    ];

    public function scopePublished($query)
    {
        return $query->where('publish', 1);
    }

    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class, 'photo_galleries_image')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order', 'asc');
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }
}
