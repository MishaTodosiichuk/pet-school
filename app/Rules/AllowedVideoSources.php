<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\HtmlText;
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
        foreach (HtmlText::sources(is_string($value) ? $value : '', 'iframe') as $src) {
            if (! preg_match(self::ALLOWED_SRC, $src)) {
                $fail('Вбудувати можна лише відео з YouTube або Vimeo. На відео з інших сайтів додайте звичайне посилання.');

                return;
            }
        }
    }
}
