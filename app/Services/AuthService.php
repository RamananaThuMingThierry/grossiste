<?php

namespace App\Services;

use App\Interfaces\AuthInterface;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private AuthInterface $authRepository) {}

    public function authenticate(string $matricule, string $password): User
    {
        $user = $this->authRepository->findActiveUserByMatricule($matricule);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'matricule' => 'Le matricule ou le mot de passe est incorrect.',
            ]);
        }

        $this->authRepository->recordSuccessfulLogin($user);

        return $user;
    }
}
