<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Interfaces\UserManagementInterface;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UserManagementService
{
    public function __construct(private UserManagementInterface $userManagementRepository) {}

    public function users(
        string $search,
        bool $trashed,
        ?string $status,
        string $sortBy,
        string $sortDirection,
        int $perPage,
    ): LengthAwarePaginator {
        return $this->userManagementRepository->paginateUsers(
            $search,
            $trashed,
            $status,
            $sortBy,
            $sortDirection,
            $perPage,
        );
    }

    /** @return Collection<int, Role> */
    public function roles(): Collection
    {
        return $this->userManagementRepository->roles();
    }

    /** @param array{name: string, matricule: string, email: string, phone?: ?string, status: string, password: string, role_names: list<string>} $data */
    public function createUser(User $actor, array $data): User
    {
        $this->ensureIdentityIsAvailable($data['matricule'], $data['email']);
        $this->authorizeRoleAssignment($actor, $data['role_names']);

        $avatar = $data['avatar'] ?? null;
        $roleNames = $data['role_names'];
        unset($data['role_names'], $data['avatar'], $data['remove_avatar']);

        if ($avatar instanceof UploadedFile) {
            $data['avatar'] = $this->storeAvatar($avatar);
        }

        try {
            return $this->userManagementRepository->createUser($data, $roleNames);
        } catch (Throwable $exception) {
            if (isset($data['avatar'])) {
                Storage::disk('public')->delete($data['avatar']);
            }

            throw $exception;
        }
    }

    /** @param array{name: string, matricule: string, email: string, phone?: ?string, status: string, password?: ?string, role_names: list<string>} $data */
    public function updateUser(User $actor, string $encryptedId, array $data): User
    {
        $user = $this->findUserByEncryptedId($encryptedId);
        $this->ensureIdentityIsAvailable($data['matricule'], $data['email'], $user->id);
        $this->authorizeRoleAssignment($actor, $data['role_names'], $user);

        $oldAvatar = $user->avatar;
        $avatar = $data['avatar'] ?? null;
        $removeAvatar = (bool) ($data['remove_avatar'] ?? false);
        $roleNames = $data['role_names'];
        unset($data['role_names'], $data['encrypted_id'], $data['avatar'], $data['remove_avatar']);

        if ($avatar instanceof UploadedFile) {
            $data['avatar'] = $this->storeAvatar($avatar);
        } elseif ($removeAvatar) {
            $data['avatar'] = null;
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        try {
            $updatedUser = $this->userManagementRepository->updateUser($user, $data, $roleNames);
        } catch (Throwable $exception) {
            if (isset($data['avatar']) && $data['avatar'] !== $oldAvatar) {
                Storage::disk('public')->delete($data['avatar']);
            }

            throw $exception;
        }

        if ($oldAvatar !== null && $oldAvatar !== $updatedUser->avatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $updatedUser;
    }

    public function deleteUser(User $actor, string $encryptedId): void
    {
        $user = $this->findUserByEncryptedId($encryptedId);

        if ($user->is($actor)) {
            throw new AuthorizationException('Vous ne pouvez pas supprimer votre propre compte.');
        }

        if (! $actor->hasRole(RoleEnum::SUPER_ADMIN->value) && $user->hasAnyRole([
            RoleEnum::ADMIN->value,
            RoleEnum::SUPER_ADMIN->value,
        ])) {
            throw new AuthorizationException('Seul un super administrateur peut supprimer un compte administrateur.');
        }

        $avatar = $user->avatar;
        $this->userManagementRepository->deleteUser($user);

        if ($avatar !== null) {
            Storage::disk('public')->delete($avatar);
        }
    }

    public function restoreUser(string $encryptedId): User
    {
        $user = $this->findUserByEncryptedId($encryptedId, true);

        if (! $user->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Ce compte n’est pas supprimé.',
            ]);
        }

        return $this->userManagementRepository->restoreUser($user);
    }

    /** @param list<string> $roleNames */
    private function authorizeRoleAssignment(User $actor, array $roleNames, ?User $targetUser = null): void
    {
        $currentRoleNames = $targetUser?->roles->pluck('name')->all() ?? [];
        $rolesAreChanging = $targetUser !== null && array_diff($currentRoleNames, $roleNames) !== []
            || $targetUser !== null && array_diff($roleNames, $currentRoleNames) !== [];

        $roleAssignmentIsChanging = $targetUser === null ? $roleNames !== [] : $rolesAreChanging;

        if ($roleAssignmentIsChanging && ! $actor->can('users.assign_roles')) {
            throw new AuthorizationException;
        }

        if ($actor->hasRole(RoleEnum::SUPER_ADMIN->value)) {
            return;
        }

        $protectedRoleNames = [RoleEnum::ADMIN->value, RoleEnum::SUPER_ADMIN->value];

        $existingProtectedRoles = $targetUser?->roles
            ->pluck('name')
            ->intersect($protectedRoleNames)
            ->all() ?? [];
        $newProtectedRoles = array_diff(array_intersect($roleNames, $protectedRoleNames), $existingProtectedRoles);

        if ($newProtectedRoles !== []) {
            throw new AuthorizationException('Seul un super administrateur peut attribuer un rôle administrateur.');
        }

        if ($targetUser !== null && $targetUser->hasAnyRole($protectedRoleNames)) {
            $currentProtectedRoles = $targetUser->roles
                ->pluck('name')
                ->intersect($protectedRoleNames)
                ->all();

            if (array_diff($currentProtectedRoles, $roleNames) !== []) {
                throw new AuthorizationException('Le rôle administrateur de ce compte ne peut pas être retiré.');
            }
        }

        if ($targetUser?->is($actor)) {
            $currentRoles = $targetUser->roles->pluck('name')->all();

            if (array_diff($currentRoles, $roleNames) !== []) {
                throw new AuthorizationException('Vous ne pouvez pas retirer vos propres rôles.');
            }
        }
    }

    private function ensureIdentityIsAvailable(string $matricule, string $email, ?int $ignoreUserId = null): void
    {
        if ($this->userManagementRepository->matriculeExists($matricule, $ignoreUserId)) {
            throw ValidationException::withMessages([
                'matricule' => 'Ce matricule est déjà utilisé.',
            ]);
        }

        if ($this->userManagementRepository->emailExists($email, $ignoreUserId)) {
            throw ValidationException::withMessages([
                'email' => 'Cette adresse e-mail est déjà utilisée.',
            ]);
        }
    }

    private function storeAvatar(UploadedFile $avatar): string
    {
        $path = $avatar->store('avatars', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Impossible d’enregistrer la photo de profil.');
        }

        return $path;
    }

    private function findUserByEncryptedId(string $encryptedId, bool $withTrashed = false): User
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Le compte sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Le compte sélectionné est invalide.',
            ]);
        }

        return $this->userManagementRepository->userById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'Le compte sélectionné est introuvable.',
            ]);
    }
}
