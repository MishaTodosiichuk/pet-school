<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Services\Menu\MenuServiceInterface;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Відновлення видаленого пункту: лише якщо він лишиться на одному з двох рівнів меню, які показує сайт.
 */
class RestoreRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! app(MenuServiceInterface::class)->canBeRestored($this->route('menu'))) {
                $validator->errors()->add(
                    'restore',
                    'Батьківський пункт видалено або він уже не верхнього рівня. Спершу відновіть його чи поверніть на верхній рівень.',
                );
            }
        });
    }
}
