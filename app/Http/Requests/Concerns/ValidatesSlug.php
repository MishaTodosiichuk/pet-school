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
     * Символи («/», «?», «#», пробіл), з якими сторінку за адресою не відкрити, заборонено. Заборона з'явилась пізніше
     * за контент, тож для наявного запису ($record) діє лише на змінений слаг.
     *
     * @return array<mixed>
     */
    protected function slugRules(string $table, ?Model $record = null): array
    {
        return [
            'nullable',
            'string',
            'max:100',
            'min:3',
            Rule::unique($table, 'slug')->ignore($record?->getKey()),
            ...($record === null || $this->input('slug') !== $record->slug ? ['regex:/^[\pL\pN_-]+$/u'] : []),
        ];
    }
}
