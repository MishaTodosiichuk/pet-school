<?php

declare(strict_types=1);

namespace App\Http\Requests\News;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Правила як у створенні; slug унікальний серед інших новин.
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
        $newsId = $this->route('news')->id ?? $this->route('news');

        return [
            ...parent::rules(),
            'slug' => ['nullable', 'string', 'max:100', 'min:3', Rule::unique('news', 'slug')->ignore($newsId)],
        ];
    }
}
