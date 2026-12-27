<?php

declare(strict_types=1);

namespace App\Http\Requests\PhotoGallery;

use App\Http\Requests\Concerns\ReadsLoadedIds;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Правила як у створенні; ключ унікальний серед інших галерей.
 */
class UpdateRequest extends StoreRequest
{
    use ReadsLoadedIds;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'key' => ['required', 'string', 'max:150', 'min:3', Rule::unique('photo_galleries', 'key')->ignore($this->route('gallery'))],
            'loaded_images' => $this->loadedIdsRules(),
        ];
    }
}
