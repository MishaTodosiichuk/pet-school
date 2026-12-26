<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->url,
            'thumbUrl' => $this->thumb_url,
            'thumbSmallUrl' => $this->thumb_small_url,
            'thumbWidth' => $this->thumb_width,
            'thumbSmallWidth' => $this->thumb_small_width,
            'alt' => $this->alt,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
