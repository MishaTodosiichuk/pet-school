<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsPublishedDate;
use App\Support\HtmlText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class NewsResource extends JsonResource
{
    use FormatsPublishedDate;

    /**
     * Довжина анонсу в списку новин: картка показує до чотирьох рядків опису.
     */
    public const EXCERPT_LENGTH = 400;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    protected function baseData(): array
    {
        $firstImage = $this->images->first();

        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'viewsCount' => $this->views_count,
            'published' => $this->publishedDate($this->created_at),
            'image' => $firstImage ? new ImageResource($firstImage) : null,
        ];
    }

    /**
     * Список новин: замість повного HTML опису — короткий текстовий анонс, щоб не передавати повні описи всіх карток.
     * Окреме поле excerpt, а не description, щоб анонс і HTML опису сторінки новини не плутались на фронтенді.
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->baseData(),
            'excerpt' => Str::limit(HtmlText::toPlain($this->description), self::EXCERPT_LENGTH),
        ];
    }
}
