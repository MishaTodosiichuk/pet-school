<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Текст з HTML редактора: для анонсу новини, таблиці в адмінці й перевірки, чи порожній блок сторінки.
 */
class HtmlText
{
    /**
     * Блокові теги й <br>: лише вони розділяють слова, а рядкові (<b>, <a>) можуть стояти й посеред слова.
     */
    private const WORD_BREAKING_TAGS = 'p|div|h[1-6]|ul|ol|li|table|thead|tbody|tr|td|th|blockquote|pre|br|hr';

    /**
     * Адреси зображень з тексту; порожній рядок — <img> без src.
     *
     * @return list<string>
     */
    public static function imageSources(?string $html): array
    {
        preg_match_all('/<img\b[^>]*>/i', (string) $html, $images);

        return array_values(array_unique(array_map(
            fn (string $image): string => preg_match('/\ssrc\s*=\s*["\']?([^"\'\s>]+)/i', $image, $matches) ? $matches[1] : '',
            $images[0],
        )));
    }

    /**
     * Текст без тегів і HTML-сутностей в один рядок. Пробіл перед блоковими тегами не дає словам сусідніх абзаців
     * злипнутися, нерозривні пробіли (&nbsp;) теж зводяться до звичайних.
     *
     * @param  string  $allowedTags  теги, які лишаються в тексті (формат strip_tags(): '<iframe><video>')
     */
    public static function toPlain(?string $html, string $allowedTags = ''): string
    {
        $text = (string) preg_replace('/<(?=\/?(?:'.self::WORD_BREAKING_TAGS.')\b)/i', ' <', (string) $html);
        $text = html_entity_decode(strip_tags($text, $allowedTags), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }
}
