<?php

namespace App\Repositories;

use App\Interfaces\AccountProfileInterface;
use App\Models\User;

class AccountProfileRepository implements AccountProfileInterface
{
    /** @param array<string, mixed> $attributes */
    public function update(User $user, array $attributes): User
    {
        $user->fill($attributes)->save();

        return $user->refresh()->load('roles');
    }
}
