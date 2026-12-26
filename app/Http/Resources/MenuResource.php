<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\LaravelData\Optional;

class MenuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            // Дочірні пункти є лише в пунктів верхнього рівня (MenuData::$children — Optional, якщо не завантажені).
            'children' => $this->when(! $this->children instanceof Optional, fn () => MenuResource::collection($this->children)),
        ];
    }
}
