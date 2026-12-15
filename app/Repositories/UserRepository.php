<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

class UserRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return User::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'name', 'email'];
    }

    /**
     * Оновлює й службові поля, яких немає у fillable (remember_token, email_verified_at).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function forceUpdate(User $user, array $attributes): void
    {
        $user->forceFill($attributes)->save();
    }
}
