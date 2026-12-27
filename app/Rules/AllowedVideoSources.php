<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Вбудоване відео в тексті редактора — лише з плеєра YouTube чи Vimeo. Інші iframe (Facebook, Instagram, Dailymotion)
 * сайт вирізає під час показу, тож без цієї перевірки відео зникало б без пояснення.
 */
class AllowedVideoSources implements ValidationRule
{
    /**
     * Той самий перелік, що й ALLOWED_IFRAME_SRC у resources/js/modules/app/composables/useSanitizeHtml.ts.
     */
    private const ALLOWED_SRC = '#^(https?:)?//((www\.)?(youtube\.com|youtube-nocookie\.com)/embed/|player\.vimeo\.com/video/)#';

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        preg_match_all('/<iframe\b[^>]*>/i', is_string($value) ? $value : '', $iframes);

        foreach ($iframes[0] as $iframe) {
            $src = preg_match('/\ssrc\s*=\s*["\']?([^"\'\s>]+)/i', $iframe, $matches) ? $matches[1] : '';

            if (! preg_match(self::ALLOWED_SRC, $src)) {
                $fail('Вбудувати можна лише відео з YouTube або Vimeo. На відео з інших сайтів додайте звичайне посилання.');

                return;
            }
        }
    }
}
