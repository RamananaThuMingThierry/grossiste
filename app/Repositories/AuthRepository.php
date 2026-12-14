<?php

namespace App\Repositories;

use App\Interfaces\AuthInterface;
use App\Models\User;

class AuthRepository implements AuthInterface
{
    public function findActiveUserByMatricule(string $matricule): ?User
    {
        return User::query()
            ->where('matricule', $matricule)
            ->where('status', 'ACTIVE')
            ->first();
    }

    public function recordSuccessfulLogin(User $user): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
    }
}
