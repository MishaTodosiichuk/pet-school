<?php

namespace App\Http\Requests\Menu;

use App\Services\Menu\MenuServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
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
        $menuId = $this->route('menu')->id ?? $this->route('menu');

        return [
            'title' => ['required', 'string', 'max:150', 'min:3'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'min:3',
                Rule::unique('menus', 'slug')->ignore($menuId)],
            'publish' => ['nullable', 'boolean'],
            // Сайт показує два рівні меню: батько — лише пункт верхнього рівня, не сам пункт, а пункт із дочірніми
            // батька не має. Так само виключено й зациклення дерева.
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('menus', 'id')->whereNull('parent_id')->withoutTrashed(),
                Rule::notIn([(int) $menuId]),
                Rule::prohibitedIf(fn () => app(MenuServiceInterface::class)->hasChildren((int) $menuId)),
            ],
            // Сторінка з кошика не підходить: пункт меню вів би на неіснуючу сторінку
            'page_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->withoutTrashed()],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.exists' => 'Батьком може бути лише пункт меню верхнього рівня.',
            'parent_id.not_in' => 'Пункт меню не може бути батьком самого себе.',
            'parent_id.prohibited' => 'Пункт меню з дочірніми пунктами не може стати дочірнім.',
        ];
    }
}
