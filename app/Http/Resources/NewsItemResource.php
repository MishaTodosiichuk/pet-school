<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class NewsItemResource extends NewsResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->baseData(),
            // Сторінка новини показує повний HTML опису
            'description' => $this->description,
            'images' => ImageResource::collection($this->images),
        ];
    }
}
