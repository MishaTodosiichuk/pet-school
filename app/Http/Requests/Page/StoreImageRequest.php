<?php

declare(strict_types=1);

namespace App\Http\Requests\Page;

use App\Http\Requests\Concerns\ValidatesImages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Фото для тексту блоку, яке редактор завантажує окремим запитом (public/js/admin.js).
 */
class StoreImageRequest extends FormRequest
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
            'image' => ['required', ...$this->imageFileRules()],
        ];
    }
}
