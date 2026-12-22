<?php

namespace App\Services;

use App\Interfaces\AccountProfileInterface;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AccountProfileService
{
    public function __construct(private AccountProfileInterface $accountProfileRepository) {}

    /** @param array<string, mixed> $data */
    public function update(User $user, array $data): User
    {
        $avatar = $data['avatar'] ?? null;
        unset($data['avatar'], $data['current_password'], $data['new_password_confirmation']);

        if ($avatar instanceof UploadedFile) {
            $path = $avatar->store('avatars', 'public');
            if ($path === false) {
                throw new RuntimeException('Impossible d’enregistrer la photo de profil.');
            }
            $data['avatar'] = $path;
        }

        if (filled($data['new_password'] ?? null)) {
            $data['password'] = $data['new_password'];
        }
        unset($data['new_password']);

        $oldAvatar = $user->avatar;

        try {
            $updatedUser = $this->accountProfileRepository->update($user, $data);
        } catch (Throwable $exception) {
            if (isset($data['avatar'])) {
                Storage::disk('public')->delete($data['avatar']);
            }
            throw $exception;
        }

        if ($oldAvatar !== null && $updatedUser->avatar !== $oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $updatedUser;
    }
}
