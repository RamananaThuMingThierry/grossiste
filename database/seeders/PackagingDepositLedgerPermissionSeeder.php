<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PackagingDepositLedgerPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::findOrCreate(PermissionEnum::PACKAGING_DEPOSITS_VIEW->value, 'web');

        foreach ([
            RoleEnum::ADMIN,
            RoleEnum::DEPOT_MANAGER,
            RoleEnum::STOCK_MANAGER,
            RoleEnum::ACCOUNTANT,
            RoleEnum::AUDITOR,
        ] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
