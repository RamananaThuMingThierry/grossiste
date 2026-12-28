<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CashMovementPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([
            PermissionEnum::CashMovementsView,
            PermissionEnum::CashMovementsCreate,
            PermissionEnum::CashMovementsReverse,
        ])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));

        Role::findByName(RoleEnum::ADMIN->value, 'web')->givePermissionTo($permissions);
        Role::findByName(RoleEnum::CASHIER->value, 'web')->givePermissionTo([
            PermissionEnum::CashMovementsView->value,
            PermissionEnum::CashMovementsCreate->value,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
