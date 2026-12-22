<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Interfaces\AdminSettingsInterface;
use App\Models\CompanySetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminSettingsService
{
    public function __construct(private AdminSettingsInterface $adminSettingsRepository) {}

    public function companySetting(): ?CompanySetting
    {
        return $this->adminSettingsRepository->companySetting();
    }

    /** @param array<string, mixed> $data */
    public function saveCompanySetting(array $data): CompanySetting
    {
        $companySetting = $this->companySetting();
        $previousLogo = $companySetting?->logo;
        $logo = $data['logo'] ?? null;

        if ($logo !== null) {
            $data['logo'] = $logo->store('company', 'public');
        } elseif ($companySetting !== null) {
            unset($data['logo']);
        }

        $companySetting = $this->adminSettingsRepository->saveCompanySetting($data);

        if ($logo !== null && $previousLogo !== null) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $companySetting;
    }

    /** @return Collection<int, Role> */
    public function roles(): Collection
    {
        return $this->adminSettingsRepository->roles();
    }

    /** @return Collection<int, Permission> */
    public function permissions(): Collection
    {
        return $this->adminSettingsRepository->permissions();
    }

    /** @param array{name: string, permission_names: list<string>} $data */
    public function createRole(User $actor, array $data): Role
    {
        if (RoleEnum::tryFrom($data['name']) !== null) {
            throw ValidationException::withMessages([
                'name' => 'Ce nom est réservé à un rôle système.',
            ]);
        }

        if ($this->adminSettingsRepository->roleNameExists($data['name'])) {
            throw ValidationException::withMessages([
                'name' => 'Ce rôle existe déjà.',
            ]);
        }

        $this->authorizePermissionAssignment($actor, $data['permission_names']);

        return $this->adminSettingsRepository->createRole($data['name'], $data['permission_names']);
    }

    /** @param array{name: string, permission_names: list<string>} $data */
    public function updateRole(User $actor, string $encryptedId, array $data): Role
    {
        $role = $this->findRoleByEncryptedId($encryptedId);

        if ($role->name === RoleEnum::SUPER_ADMIN->value) {
            throw new AuthorizationException('Le rôle SUPER_ADMIN est protégé.');
        }

        if (RoleEnum::tryFrom($role->name) !== null && $data['name'] !== $role->name) {
            throw ValidationException::withMessages([
                'name' => 'Le nom d’un rôle système ne peut pas être modifié.',
            ]);
        }

        if (RoleEnum::tryFrom($data['name']) !== null && $data['name'] !== $role->name) {
            throw ValidationException::withMessages([
                'name' => 'Ce nom est réservé à un rôle système.',
            ]);
        }

        if ($this->adminSettingsRepository->roleNameExists($data['name'], $role->id)) {
            throw ValidationException::withMessages([
                'name' => 'Ce rôle existe déjà.',
            ]);
        }

        $this->authorizePermissionAssignment($actor, $data['permission_names'], $role);

        return $this->adminSettingsRepository->updateRole($role, $data['name'], $data['permission_names']);
    }

    public function deleteRole(string $encryptedId): void
    {
        $role = $this->findRoleByEncryptedId($encryptedId);

        if (RoleEnum::tryFrom($role->name) !== null) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Les rôles système ne peuvent pas être supprimés.',
            ]);
        }

        $this->adminSettingsRepository->deleteRole($role);
    }

    private function findRoleByEncryptedId(string $encryptedId): Role
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Le rôle sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Le rôle sélectionné est invalide.',
            ]);
        }

        return $this->adminSettingsRepository->roleById((int) $id)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'Le rôle sélectionné est introuvable.',
            ]);
    }

    /** @param list<string> $permissionNames */
    private function authorizePermissionAssignment(User $actor, array $permissionNames, ?Role $role = null): void
    {
        if (! $actor->can('roles.assign_permissions')) {
            throw new AuthorizationException;
        }

        if ($actor->hasRole(RoleEnum::SUPER_ADMIN->value)) {
            return;
        }

        $availablePermissionNames = $actor->getAllPermissions()->pluck('name')->all();

        if ($role !== null) {
            $availablePermissionNames = array_merge(
                $availablePermissionNames,
                $role->permissions->pluck('name')->all(),
            );
        }

        if (array_diff($permissionNames, $availablePermissionNames) !== []) {
            throw new AuthorizationException('Vous ne pouvez pas attribuer des permissions que vous ne possédez pas.');
        }
    }
}
