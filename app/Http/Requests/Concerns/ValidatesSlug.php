<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Правила слагу запису, який сайт відкриває за адресою зі слагом (новини, меню).
 */
trait ValidatesSlug
{
    /**
     * Символи («/», «?», «#», пробіл), з якими сторінку за адресою не відкрити, і слаг, коротший за 3 символи,
     * заборонено. На сайті вже можуть бути записи з такими слагами (короткий будувався й автоматично, з назви «№ 1»),
     * тож для наявного запису ($record) обмеження діють лише на змінений слаг.
     *
     * @return array<mixed>
     */
    protected function slugRules(string $table, ?Model $record = null): array
    {
        return [
            'nullable',
            'string',
            'max:100',
            Rule::unique($table, 'slug')->ignore($record?->getKey()),
            ...($record === null || $this->input('slug') !== $record->slug ? ['min:3', 'regex:/^[\pL\pN_-]+$/u'] : []),
        ];
    }
}
