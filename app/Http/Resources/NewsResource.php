<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class NewsResource extends JsonResource
{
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
            'published' => $this->created_at ? $this->created_at->format('d.m.Y H:i') : null,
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
            'excerpt' => $this->excerpt((string) $this->description),
        ];
    }

    /**
     * Текст опису без тегів і HTML-сутностей, обрізаний до EXCERPT_LENGTH. Пробіл перед кожним тегом не дає словам
     * сусідніх абзаців злипнутися, нерозривні пробіли (&nbsp;) теж зводяться до звичайних.
     */
    private function excerpt(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));

        return Str::limit($text, self::EXCERPT_LENGTH);
    }
}
