<?php

namespace App\Repositories;

use App\Interfaces\AdminSettingsInterface;
use App\Models\CompanySetting;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;

class AdminSettingsRepository implements AdminSettingsInterface
{
    public function companySetting(): ?CompanySetting
    {
        return CompanySetting::query()->first();
    }

    public function saveCompanySetting(array $data): CompanySetting
    {
        $companySetting = CompanySetting::query()->first() ?? new CompanySetting;
        $companySetting->fill($data)->save();

        return $companySetting->refresh();
    }

    public function roles(): Collection
    {
        return Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();
    }

    public function permissions(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();
    }

    public function roleById(int $id): ?Role
    {
        return Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->find($id);
    }

    public function roleNameExists(string $name, ?int $ignoreId = null): bool
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->where('name', $name)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function createRole(string $name, array $permissionNames): Role
    {
        $role = Role::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($permissionNames);

        return $role->load('permissions');
    }

    public function updateRole(Role $role, string $name, array $permissionNames): Role
    {
        $role->forceFill(['name' => $name])->save();
        $role->syncPermissions($permissionNames);

        return $role->refresh()->load('permissions');
    }

    public function deleteRole(Role $role): void
    {
        $role->delete();
    }
}
