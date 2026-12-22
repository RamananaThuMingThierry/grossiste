<?php

namespace App\Interfaces;

use App\Models\User;

interface AccountProfileInterface
{
    /** @param array<string, mixed> $attributes */
    public function update(User $user, array $attributes): User;
}
