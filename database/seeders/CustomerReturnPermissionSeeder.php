<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomerReturnPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([PermissionEnum::CustomerReturnsView, PermissionEnum::CustomerReturnsCreate, PermissionEnum::CustomerReturnsUpdate, PermissionEnum::CustomerReturnsVerify, PermissionEnum::CustomerReturnsCancel])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));
        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN] as $role) {
            Role::findByName($role->value, 'web')->givePermissionTo($permissions);
        }
        Role::findByName(RoleEnum::CASHIER->value, 'web')->givePermissionTo([
            PermissionEnum::CustomerReturnsView->value,
            PermissionEnum::CustomerReturnsCreate->value,
            PermissionEnum::CustomerReturnsUpdate->value,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
