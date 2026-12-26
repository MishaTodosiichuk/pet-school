<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\User;

interface UserServiceInterface
{
    /**
     * Змінює пароль адміна з профілю (поточний пароль уже перевірено валідацією).
     */
    public function updatePassword(User $user, string $password): void;

    /**
     * Позначає email підтвердженим і надсилає подію Verified; повторне підтвердження нічого не змінює.
     */
    public function markEmailAsVerified(User $user): void;
}
