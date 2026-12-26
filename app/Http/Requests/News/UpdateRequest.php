<?php

declare(strict_types=1);

namespace App\Http\Requests\News;

use App\Http\Requests\Concerns\DetectsChangedText;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Правила як у створенні; slug унікальний серед інших новин, обмеження опису — лише для зміненого.
 */
class UpdateRequest extends StoreRequest
{
    use DetectsChangedText;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'slug' => $this->slugRules('news', $this->route('news')),
        ];
    }

    protected function descriptionChanged(mixed $description): bool
    {
        return $this->textChanged($description, $this->route('news')->description);
    }
}
