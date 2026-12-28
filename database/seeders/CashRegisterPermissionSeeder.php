<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CashRegisterPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([
            PermissionEnum::CashRegistersView,
            PermissionEnum::CashRegistersCreate,
            PermissionEnum::CashRegistersUpdate,
            PermissionEnum::CashRegistersDelete,
            PermissionEnum::CashRegistersRestore,
            PermissionEnum::CashRegistersAssignUsers,
            PermissionEnum::CashSessionsView,
            PermissionEnum::CashSessionsOpen,
            PermissionEnum::CashSessionsClose,
            PermissionEnum::CashSessionsValidate,
            PermissionEnum::CashSessionsCancel,
        ])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));

        Role::findByName(RoleEnum::ADMIN->value, 'web')->givePermissionTo($permissions);
        Role::findByName(RoleEnum::CASHIER->value, 'web')->givePermissionTo([
            PermissionEnum::CashSessionsView->value,
            PermissionEnum::CashSessionsOpen->value,
            PermissionEnum::CashSessionsClose->value,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
