<?php

declare(strict_types=1);

namespace App\Http\Requests\News;

use App\Http\Requests\Concerns\ValidatesImages;
use App\Http\Requests\Concerns\ValidatesSlug;
use App\Rules\AllowedVideoSources;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Fluent;

class StoreRequest extends FormRequest
{
    use ValidatesImages, ValidatesSlug;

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
            'slug' => $this->slugRules('news'),
            // Заборона зображень і чужих відео — у withValidator(): лише для нового й зміненого опису
            'description' => ['required', 'string', 'max:10000'],
            'publish' => ['sometimes', 'boolean'],

            ...$this->imageRules(),
        ];
    }

    /**
     * Зображення в описі лягали б base64 у HTML і роздували відповіді API: для них є поле images_uploads. Обмеження
     * з'явились пізніше за контент, тож перевіряються лише для нового й зміненого опису: стару новину з картинкою в
     * описі можна зберегти, не чіпаючи опис.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->sometimes(
            'description',
            ['not_regex:/<img\\b/i', new AllowedVideoSources],
            fn (Fluent $input) => $this->descriptionChanged($input->get('description')),
        );
    }

    /**
     * Чи новий або змінений опис. Під час створення новини опис завжди новий.
     */
    protected function descriptionChanged(mixed $description): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'description.not_regex' => 'Опис не може містити зображень: додайте їх у поле зображень новини.',
        ];
    }
}
