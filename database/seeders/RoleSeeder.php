<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        foreach (RoleEnum::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        // Super administrateur
        Role::findByName(RoleEnum::SUPER_ADMIN->value, 'web')
            ->syncPermissions(Permission::where('guard_name', 'web')->get());

        // Permissions initiales de l'administrateur
        $this->assignPermissions(RoleEnum::ADMIN, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::USERS_VIEW,
            PermissionEnum::USERS_CREATE,
            PermissionEnum::USERS_UPDATE,
            PermissionEnum::USERS_DELETE,
            PermissionEnum::USERS_RESTORE,
            PermissionEnum::USERS_ASSIGN_ROLES,
            PermissionEnum::ROLES_VIEW,
            PermissionEnum::ROLES_CREATE,
            PermissionEnum::ROLES_UPDATE,
            PermissionEnum::ROLES_DELETE,
            PermissionEnum::ROLES_ASSIGN_PERMISSIONS,
            PermissionEnum::PERMISSIONS_VIEW,
            PermissionEnum::WAREHOUSES_VIEW,
            PermissionEnum::WAREHOUSES_CREATE,
            PermissionEnum::WAREHOUSES_UPDATE,
            PermissionEnum::WAREHOUSES_DELETE,
            PermissionEnum::WAREHOUSES_RESTORE,
            PermissionEnum::WAREHOUSES_ASSIGN_USERS,
            PermissionEnum::COMPANY_VIEW,
            PermissionEnum::COMPANY_UPDATE,
            PermissionEnum::SETTINGS_VIEW,
            PermissionEnum::SETTINGS_UPDATE,
            PermissionEnum::AUDIT_LOGS_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::REPORTS_EXPORT,
        ]);

        $this->assignPermissions(RoleEnum::DEPOT_MANAGER, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::WAREHOUSES_VIEW,
            PermissionEnum::REPORTS_VIEW,
        ]);

        $this->assignPermissions(RoleEnum::ACCOUNTANT, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::REPORTS_EXPORT,
        ]);

        $this->assignPermissions(RoleEnum::AUDITOR, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::AUDIT_LOGS_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::REPORTS_EXPORT,
        ]);

        foreach ([
            RoleEnum::CASHIER,
            RoleEnum::STOCK_MANAGER,
            RoleEnum::WAREHOUSE_AGENT,
            RoleEnum::DELIVERY_AGENT,
        ] as $role) {
            $this->assignPermissions($role, [
                PermissionEnum::DASHBOARD_VIEW,
            ]);
        }

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }

    private function assignPermissions(
        RoleEnum $role,
        array $permissions
    ): void {
        Role::findByName($role->value, 'web')
            ->syncPermissions(array_map(
                fn (PermissionEnum $permission) => $permission->value,
                $permissions,
            ));
    }
}
