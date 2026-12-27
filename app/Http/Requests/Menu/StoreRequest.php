<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Http\Requests\Concerns\ValidatesSlug;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    use ValidatesSlug;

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
            'slug' => $this->slugRules('menus'),
            'publish' => ['sometimes', 'boolean'],
            // Сайт показує два рівні меню: батьком може бути лише пункт верхнього рівня. Видалені (у кошику) пункти
            // та сторінки не підходять: прив'язка до них зникла б із сайту
            'parent_id' => ['nullable', 'integer', Rule::exists('menus', 'id')->whereNull('parent_id')->withoutTrashed()],
            'page_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->withoutTrashed()],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.exists' => 'Батьком може бути лише пункт меню верхнього рівня.',
            'page_id.exists' => 'Цю сторінку видалено: відновіть її або оберіть іншу.',
        ];
    }
}
