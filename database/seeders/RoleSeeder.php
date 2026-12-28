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
            PermissionEnum::CashSessionCountsView,
            PermissionEnum::CashSessionCountsCreate,
            PermissionEnum::CashSessionCountsVerify,
            PermissionEnum::CashDenominationsView,
            PermissionEnum::CashDenominationsCreate,
            PermissionEnum::CashDenominationsUpdate,
            PermissionEnum::CashDenominationsDelete,
            PermissionEnum::CashMovementTypesView,
            PermissionEnum::CashMovementTypesCreate,
            PermissionEnum::CashMovementTypesUpdate,
            PermissionEnum::CashMovementTypesDelete,
            PermissionEnum::CashMovementsView,
            PermissionEnum::CashMovementsCreate,
            PermissionEnum::CashMovementsReverse,
            PermissionEnum::CATEGORIES_VIEW,
            PermissionEnum::CATEGORIES_CREATE,
            PermissionEnum::CATEGORIES_UPDATE,
            PermissionEnum::CATEGORIES_DELETE,
            PermissionEnum::CATEGORIES_RESTORE,
            PermissionEnum::BRANDS_VIEW,
            PermissionEnum::BRANDS_CREATE,
            PermissionEnum::BRANDS_UPDATE,
            PermissionEnum::BRANDS_DELETE,
            PermissionEnum::BRANDS_RESTORE,
            PermissionEnum::UNITS_VIEW,
            PermissionEnum::UNITS_CREATE,
            PermissionEnum::UNITS_UPDATE,
            PermissionEnum::UNITS_DELETE,
            PermissionEnum::UNITS_RESTORE,
            PermissionEnum::PACKAGING_TYPES_VIEW,
            PermissionEnum::PACKAGING_TYPES_CREATE,
            PermissionEnum::PACKAGING_TYPES_UPDATE,
            PermissionEnum::PACKAGING_TYPES_DELETE,
            PermissionEnum::PACKAGING_TYPES_RESTORE,
            PermissionEnum::PACKAGINGS_VIEW,
            PermissionEnum::PACKAGINGS_CREATE,
            PermissionEnum::PACKAGINGS_UPDATE,
            PermissionEnum::PACKAGINGS_DELETE,
            PermissionEnum::PACKAGINGS_RESTORE,
            PermissionEnum::PACKAGING_STOCKS_VIEW,
            PermissionEnum::PACKAGING_STOCKS_EXPORT,
            PermissionEnum::PACKAGING_MOVEMENTS_VIEW,
            PermissionEnum::PACKAGING_MOVEMENTS_EXPORT,
            PermissionEnum::PACKAGING_INVENTORIES_VIEW,
            PermissionEnum::PACKAGING_INVENTORIES_CREATE,
            PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
            PermissionEnum::PACKAGING_INVENTORIES_COUNT,
            PermissionEnum::PACKAGING_INVENTORIES_VALIDATE,
            PermissionEnum::PACKAGING_INVENTORIES_CANCEL,
            PermissionEnum::PACKAGING_INVENTORIES_EXPORT,
            PermissionEnum::PACKAGING_ALERTS_VIEW,
            PermissionEnum::PACKAGING_DASHBOARD_VIEW,
            PermissionEnum::PACKAGING_REPORTS_VIEW,
            PermissionEnum::PACKAGING_REPORTS_EXPORT,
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
            PermissionEnum::PACKAGING_STOCKS_VIEW,
            PermissionEnum::PACKAGING_MOVEMENTS_VIEW,
            PermissionEnum::PACKAGING_INVENTORIES_VIEW,
            PermissionEnum::PACKAGING_INVENTORIES_CREATE,
            PermissionEnum::PACKAGING_INVENTORIES_UPDATE,
            PermissionEnum::PACKAGING_INVENTORIES_COUNT,
            PermissionEnum::PACKAGING_INVENTORIES_VALIDATE,
            PermissionEnum::PACKAGING_INVENTORIES_CANCEL,
            PermissionEnum::PACKAGING_ALERTS_VIEW,
            PermissionEnum::PACKAGING_DASHBOARD_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::PACKAGING_REPORTS_VIEW,
        ]);

        $this->assignPermissions(RoleEnum::ACCOUNTANT, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::PACKAGING_DASHBOARD_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::REPORTS_EXPORT,
            PermissionEnum::PACKAGING_REPORTS_VIEW,
            PermissionEnum::PACKAGING_REPORTS_EXPORT,
        ]);

        $this->assignPermissions(RoleEnum::AUDITOR, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::AUDIT_LOGS_VIEW,
            PermissionEnum::PACKAGING_DASHBOARD_VIEW,
            PermissionEnum::PACKAGING_ALERTS_VIEW,
            PermissionEnum::REPORTS_VIEW,
            PermissionEnum::REPORTS_EXPORT,
            PermissionEnum::PACKAGING_REPORTS_VIEW,
            PermissionEnum::PACKAGING_REPORTS_EXPORT,
        ]);

        $this->assignPermissions(RoleEnum::CASHIER, [
            PermissionEnum::DASHBOARD_VIEW,
            PermissionEnum::CATEGORIES_VIEW,
            PermissionEnum::CustomerPaymentsCreate,
            PermissionEnum::CustomersView,
            PermissionEnum::CustomersCreate,
            PermissionEnum::CashSessionsView,
            PermissionEnum::CashSessionsOpen,
            PermissionEnum::CashSessionsClose,
            PermissionEnum::CashSessionCountsView,
            PermissionEnum::CashSessionCountsCreate,
            PermissionEnum::CashMovementsView,
            PermissionEnum::CashMovementsCreate,
        ]);
        $this->assignPermissions(RoleEnum::DELIVERY_AGENT, [PermissionEnum::DASHBOARD_VIEW]);

        foreach ([
            RoleEnum::STOCK_MANAGER,
            RoleEnum::WAREHOUSE_AGENT,
        ] as $role) {
            $this->assignPermissions($role, [
                PermissionEnum::DASHBOARD_VIEW,
                PermissionEnum::PACKAGING_DASHBOARD_VIEW,
                PermissionEnum::PACKAGING_ALERTS_VIEW,
                PermissionEnum::PACKAGING_REPORTS_VIEW,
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
