<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PackagingDashboardPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::findOrCreate(PermissionEnum::PACKAGING_DASHBOARD_VIEW->value, 'web');

        foreach ([
            RoleEnum::SUPER_ADMIN,
            RoleEnum::ADMIN,
            RoleEnum::DEPOT_MANAGER,
            RoleEnum::STOCK_MANAGER,
            RoleEnum::WAREHOUSE_AGENT,
            RoleEnum::ACCOUNTANT,
            RoleEnum::AUDITOR,
        ] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
