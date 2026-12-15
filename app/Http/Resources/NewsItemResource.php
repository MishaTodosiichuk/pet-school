<?php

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
            'images' => ImageResource::collection($this->images),
        ];
    }
}
