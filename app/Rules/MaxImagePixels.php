<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Обмежує площу зображення, а не сторону: пам'ять на розпаковане зображення залежить саме від кількості пікселів, а
 * ліміт сторони відхиляв би звичайні фото з телефона (4032 × 3024).
 */
class MaxImagePixels implements ValidationRule
{
    public function __construct(private readonly int $maxPixels) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Не файл і не зображення відхиляють правила image та mimes
        $size = $value instanceof UploadedFile ? @getimagesize($value->getPathname()) : false;

        if ($size !== false && $this->maxPixels < $size[0] * $size[1]) {
            $fail(sprintf(
                'Зображення завелике: %d × %d пікселів. Дозволено до %d мегапікселів.',
                $size[0],
                $size[1],
                intdiv($this->maxPixels, 1_000_000),
            ));
        }
    }
}
