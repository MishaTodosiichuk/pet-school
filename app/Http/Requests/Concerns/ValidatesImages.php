<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Rules\MaxImagePixels;
use App\Services\Image\ImageServiceInterface;

/**
 * Правила зображень запису з галереєю (новини, фотогалереї): вибрані наявні зображення (images) і нові файли
 * (images_uploads). Порожнє значення замість списку відхиляється: сервіс приймає лише масив.
 */
trait ValidatesImages
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function imageRules(): array
    {
        return [
            'images' => ['sometimes', 'array'],
            'images.*' => ['integer', 'exists:images,id'],

            'images_uploads' => ['sometimes', 'array', 'max:'.ImageServiceInterface::MAX_UPLOADS],
            'images_uploads.*' => $this->imageFileRules(),
        ];
    }

    /**
     * Правила одного файлу зображення.
     *
     * @return array<mixed>
     */
    protected function imageFileRules(): array
    {
        return [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:'.ImageServiceInterface::MAX_UPLOAD_KILOBYTES,
            new MaxImagePixels(ImageServiceInterface::MAX_UPLOAD_PIXELS),
        ];
    }
}
