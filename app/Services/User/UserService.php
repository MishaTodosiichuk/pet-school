<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Data\UserData;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\BaseService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService extends BaseService implements UserServiceInterface
{
    public function __construct(private readonly UserRepository $userRepository)
    {
        parent::__construct($userRepository);
    }

    protected function dataClass(): string
    {
        return UserData::class;
    }

    public function updatePassword(User $user, string $password): void
    {
        $this->userRepository->update($user, ['password' => Hash::make($password)]);
    }

    public function resetPassword(User $user, string $password): void
    {
        $this->userRepository->forceUpdate($user, [
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ]);

        event(new PasswordReset($user));
    }

    public function markEmailAsVerified(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $this->userRepository->forceUpdate($user, ['email_verified_at' => now()]);

        event(new Verified($user));
    }
}
