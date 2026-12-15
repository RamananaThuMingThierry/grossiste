<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PackagingReportPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $viewPermission = Permission::findOrCreate(PermissionEnum::PACKAGING_REPORTS_VIEW->value, 'web');
        $exportPermission = Permission::findOrCreate(PermissionEnum::PACKAGING_REPORTS_EXPORT->value, 'web');

        foreach ([
            RoleEnum::SUPER_ADMIN,
            RoleEnum::ADMIN,
            RoleEnum::DEPOT_MANAGER,
            RoleEnum::STOCK_MANAGER,
            RoleEnum::WAREHOUSE_AGENT,
            RoleEnum::ACCOUNTANT,
            RoleEnum::AUDITOR,
        ] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($viewPermission);
        }

        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN, RoleEnum::ACCOUNTANT, RoleEnum::AUDITOR] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($exportPermission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
