<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomerInvoicePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([PermissionEnum::CustomerInvoicesView, PermissionEnum::CustomerInvoicesCreate, PermissionEnum::CustomerInvoicesUpdate, PermissionEnum::CustomerInvoicesValidate, PermissionEnum::CustomerInvoicesCancel])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));
        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN] as $role) {
            Role::findByName($role->value, 'web')->givePermissionTo($permissions);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
