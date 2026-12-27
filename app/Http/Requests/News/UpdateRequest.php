<?php

declare(strict_types=1);

namespace App\Http\Requests\News;

use App\Http\Requests\Concerns\DetectsChangedText;
use App\Http\Requests\Concerns\ReadsLoadedIds;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Правила як у створенні; slug унікальний серед інших новин, обмеження опису — лише для зміненого.
 */
class UpdateRequest extends StoreRequest
{
    use DetectsChangedText, ReadsLoadedIds;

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
            'loaded_images' => $this->loadedIdsRules(),
        ];
    }

    protected function descriptionChanged(mixed $description): bool
    {
        return $this->textChanged($description, $this->route('news')->description);
    }
}
