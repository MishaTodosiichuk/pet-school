<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Правила зображень запису з галереєю (новини, фотогалереї): вибрані наявні зображення (images) і нові файли
 * (images_uploads).
 */
trait ValidatesImages
{
    /**
     * Найбільша сторона завантаженого зображення в пікселях. Файл обмежено й за вагою, але PNG великої площі
     * однотонного кольору важить мало, а розпакований у GD займає 4 байти на піксель. Ліміт узгоджено з
     * memory_limit 128M: 4000 × 4000 × 4 ≈ 61 МіБ лишає запас на копії й решту запиту (6000 × 6000 — вже ≈ 137 МіБ).
     * Якщо memory_limit на сервері зменшать, ліміт треба переглянути.
     */
    public const MAX_UPLOAD_SIDE = 4000;

    /**
     * @return array<string, array<mixed>>
     */
    protected function imageRules(): array
    {
        return [
            'images' => ['nullable', 'array'],
            'images.*' => ['integer', 'exists:images,id'],

            'images_uploads' => ['nullable', 'array'],
            'images_uploads.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:max_width='.self::MAX_UPLOAD_SIDE.',max_height='.self::MAX_UPLOAD_SIDE,
            ],
        ];
    }
}
