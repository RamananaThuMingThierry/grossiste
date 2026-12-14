<?php

namespace App\Interfaces;

use App\Models\User;

interface AuthInterface
{
    public function findActiveUserByMatricule(string $matricule): ?User;

    public function recordSuccessfulLogin(User $user): void;
}
