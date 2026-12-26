<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsPublishedDate;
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
            'excerpt' => $this->excerpt((string) $this->description),
        ];
    }

    /**
     * Блокові теги й <br>: лише вони розділяють слова, а рядкові (<b>, <a>) можуть стояти й посеред слова.
     */
    private const WORD_BREAKING_TAGS = 'p|div|h[1-6]|ul|ol|li|table|thead|tbody|tr|td|th|blockquote|pre|br|hr';

    /**
     * Текст опису без тегів і HTML-сутностей, обрізаний до EXCERPT_LENGTH. Пробіл перед блоковими тегами не дає словам
     * сусідніх абзаців злипнутися, нерозривні пробіли (&nbsp;) теж зводяться до звичайних.
     */
    private function excerpt(string $html): string
    {
        $text = (string) preg_replace('/<(?=\/?(?:'.self::WORD_BREAKING_TAGS.')\b)/i', ' <', $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));

        return Str::limit($text, self::EXCERPT_LENGTH);
    }
}
