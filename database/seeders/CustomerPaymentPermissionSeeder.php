<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomerPaymentPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([PermissionEnum::CustomerPaymentsView, PermissionEnum::CustomerPaymentsCreate, PermissionEnum::CustomerPaymentsUpdate, PermissionEnum::CustomerPaymentsValidate, PermissionEnum::CustomerPaymentsCancel])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));
        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN] as $role) {
            Role::findByName($role->value, 'web')->givePermissionTo($permissions);
        }
        Role::findByName(RoleEnum::CASHIER->value, 'web')->givePermissionTo([
            PermissionEnum::CustomerPaymentsView->value,
            PermissionEnum::CustomerPaymentsCreate->value,
            PermissionEnum::CustomerPaymentsUpdate->value,
            PermissionEnum::CustomerPaymentsValidate->value,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
