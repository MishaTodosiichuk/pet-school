<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class News extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * UUID — публічний ідентифікатор для сайту; автоінкрементний id лишається ключем для адмінки та зв'язків.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $table = 'news';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'views_count',
        'publish',
        'created_at',
    ];

    protected $casts = [
        'publish' => 'boolean',
    ];

    public function scopePublished($query)
    {
        return $query->where('publish', 1);
    }

    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class, 'image_news')
            // Обкладинка новини — перше зображення, а без сортування база порядку не гарантує
            ->orderByPivot('id');
    }
}
