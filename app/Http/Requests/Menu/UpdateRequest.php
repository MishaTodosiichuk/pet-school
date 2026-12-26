<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Services\Menu\MenuServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Правила як у створенні; slug унікальний серед інших пунктів, а батько не може бути самим пунктом, і пункт із
 * дочірніми батька не має.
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
        $menuId = $this->route('menu')->id ?? $this->route('menu');
        $rules = parent::rules();

        return [
            ...$rules,
            'slug' => ['nullable', 'string', 'max:100', 'min:3', Rule::unique('menus', 'slug')->ignore($menuId)],
            // Так само виключено й зациклення дерева: батько — не сам пункт; пункт із дочірніми лишається верхнього
            // рівня, інакше його дочірні опинилися б на третьому
            'parent_id' => [
                ...$rules['parent_id'],
                Rule::notIn([(int) $menuId]),
                Rule::prohibitedIf(fn () => app(MenuServiceInterface::class)->hasChildren((int) $menuId)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'parent_id.not_in' => 'Пункт меню не може бути батьком самого себе.',
            'parent_id.prohibited' => 'Пункт меню з дочірніми пунктами (зокрема видаленими) не може стати дочірнім.',
        ];
    }
}
