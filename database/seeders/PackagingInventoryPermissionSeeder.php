<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PackagingInventoryPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByRole = [
            [RoleEnum::SUPER_ADMIN, [
                PermissionEnum::PACKAGING_INVENTORIES_VIEW,
                PermissionEnum::PACKAGING_INVENTORIES_CREATE,
                PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
                PermissionEnum::PACKAGING_INVENTORIES_COUNT,
                PermissionEnum::PACKAGING_INVENTORIES_VALIDATE,
                PermissionEnum::PACKAGING_INVENTORIES_CANCEL,
                PermissionEnum::PACKAGING_INVENTORIES_EXPORT,
            ]],
            [RoleEnum::ADMIN, [
                PermissionEnum::PACKAGING_INVENTORIES_VIEW,
                PermissionEnum::PACKAGING_INVENTORIES_CREATE,
                PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
                PermissionEnum::PACKAGING_INVENTORIES_COUNT,
                PermissionEnum::PACKAGING_INVENTORIES_VALIDATE,
                PermissionEnum::PACKAGING_INVENTORIES_CANCEL,
                PermissionEnum::PACKAGING_INVENTORIES_EXPORT,
            ]],
            [RoleEnum::DEPOT_MANAGER, [
                PermissionEnum::PACKAGING_INVENTORIES_VIEW,
                PermissionEnum::PACKAGING_INVENTORIES_CREATE,
                PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
                PermissionEnum::PACKAGING_INVENTORIES_COUNT,
                PermissionEnum::PACKAGING_INVENTORIES_VALIDATE,
                PermissionEnum::PACKAGING_INVENTORIES_CANCEL,
            ]],
            [RoleEnum::STOCK_MANAGER, [
                PermissionEnum::PACKAGING_INVENTORIES_VIEW,
                PermissionEnum::PACKAGING_INVENTORIES_CREATE,
                PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
                PermissionEnum::PACKAGING_INVENTORIES_COUNT,
            ]],
            [RoleEnum::WAREHOUSE_AGENT, [
                PermissionEnum::PACKAGING_INVENTORIES_VIEW,
                PermissionEnum::PACKAGING_INVENTORIES_COUNT,
            ]],
        ];

        foreach ($permissionsByRole as [$roleEnum, $permissionEnums]) {
            $role = Role::findByName($roleEnum->value, 'web');

            foreach ($permissionEnums as $permissionEnum) {
                $permission = Permission::findOrCreate($permissionEnum->value, 'web');
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
