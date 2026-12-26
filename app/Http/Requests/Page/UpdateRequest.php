<?php

declare(strict_types=1);

namespace App\Http\Requests\Page;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Правила як у створенні; наявні блоки ще й передають свій id.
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
        return [
            ...parent::rules(),
            // distinct: два рядки з одним id оновили б один блок двічі, і другий блок зник би
            'blocks.*.id' => ['nullable', 'integer', 'distinct'],
        ];
    }
}
