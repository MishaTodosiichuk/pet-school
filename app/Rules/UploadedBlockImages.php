<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Image\ImageServiceInterface;
use App\Support\HtmlText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Фото в тексті блоку — лише завантажені кнопкою редактора. Base64 роздував би відповідь сторінки, чуже фото може
 * зникнути, а файл, якого вже немає (фото прибрали в іншій вкладці), показувався б битим.
 */
class UploadedBlockImages implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sources = HtmlText::sources(is_string($value) ? $value : '', 'img');

        if (array_diff($sources, array_keys(app(ImageServiceInterface::class)->editorImageIds($sources))) !== []) {
            $fail('У тексті блоку є фото, якого немає на сайті. Приберіть його й додайте файлом: кнопкою «Картинка» в редакторі.');
        }
    }
}
