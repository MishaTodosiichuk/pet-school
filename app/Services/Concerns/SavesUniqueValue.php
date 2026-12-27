<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Збереження запису з унікальним полем: значення могло стати зайнятим уже після валідації, іншим одночасним запитом.
 */
trait SavesUniqueValue
{
    /**
     * Зберігає запис однією транзакцією. Якщо значення поля встиг зайняти інший запит, адмін отримує помилку поля форми,
     * а не 500.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $save
     * @return TResult
     */
    protected function savingUniqueValue(string $field, string $message, Closure $save): mixed
    {
        try {
            return DB::transaction($save);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
