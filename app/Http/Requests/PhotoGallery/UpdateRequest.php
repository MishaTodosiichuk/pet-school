<?php

declare(strict_types=1);

namespace App\Http\Requests\PhotoGallery;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Правила як у створенні; ключ унікальний серед інших галерей.
 */
class UpdateRequest extends StoreRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $galleryId = $this->route('gallery')->id ?? $this->route('gallery');

        return [
            ...parent::rules(),
            'key' => ['required', 'string', 'max:150', 'min:3', Rule::unique('photo_galleries', 'key')->ignore($galleryId)],
        ];
    }
}
