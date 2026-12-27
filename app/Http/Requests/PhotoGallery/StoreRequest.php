<?php

declare(strict_types=1);

namespace App\Http\Requests\PhotoGallery;

use App\Http\Requests\Concerns\ValidatesImages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    use ValidatesImages;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150', 'min:3'],
            'key' => ['required', 'string', 'max:150', 'min:3', 'unique:photo_galleries,key'],
            'publish' => ['sometimes', 'boolean'],

            ...$this->imageRules(),
        ];
    }
}
