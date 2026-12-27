<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Data\ImageData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Фото для вставлення в текст редактора: зменшена копія та її розміри. З розмірами в <img> сторінка тримає місце під
 * фото ще до його завантаження.
 *
 * @mixin ImageData
 */
class EditorImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->thumb_url,
            'width' => $this->thumb_width,
            'height' => (int) round($this->height * $this->thumb_width / $this->width),
        ];
    }
}
