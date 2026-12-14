<?php

namespace App\Interfaces;

use App\Models\CompanySetting;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;

interface AdminSettingsInterface
{
    public function companySetting(): ?CompanySetting;

    /** @param array<string, mixed> $data */
    public function saveCompanySetting(array $data): CompanySetting;

    /** @return Collection<int, Role> */
    public function roles(): Collection;

    /** @return Collection<int, Permission> */
    public function permissions(): Collection;

    public function roleById(int $id): ?Role;

    public function roleNameExists(string $name, ?int $ignoreId = null): bool;

    /** @param list<string> $permissionNames */
    public function createRole(string $name, array $permissionNames): Role;

    /** @param list<string> $permissionNames */
    public function updateRole(Role $role, string $name, array $permissionNames): Role;

    public function deleteRole(Role $role): void;
}
