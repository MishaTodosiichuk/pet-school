<?php

declare(strict_types=1);

namespace App\Http\Requests\News;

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
            'slug' => ['nullable', 'string', 'max:100', 'min:3', 'unique:news,slug'],
            // Зображення в описі лягали б base64 у HTML і роздували відповіді API: для них є поле images_uploads
            'description' => ['required', 'string', 'max:10000', 'not_regex:/<img\\b/i'],
            'publish' => ['nullable', 'boolean'],

            ...$this->imageRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'description.not_regex' => 'Опис не може містити зображень: додайте їх у поле зображень новини.',
        ];
    }
}
