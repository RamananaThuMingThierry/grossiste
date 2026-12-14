<?php

namespace App\Enums;

enum PermissionEnum: string
{
    // Dashboard
    case DASHBOARD_VIEW = 'dashboard.view';

    // Users
    case USERS_VIEW = 'users.view';
    case USERS_CREATE = 'users.create';
    case USERS_UPDATE = 'users.update';
    case USERS_DELETE = 'users.delete';
    case USERS_RESTORE = 'users.restore';
    case USERS_ASSIGN_ROLES = 'users.assign_roles';

    // Roles
    case ROLES_VIEW = 'roles.view';
    case ROLES_CREATE = 'roles.create';
    case ROLES_UPDATE = 'roles.update';
    case ROLES_DELETE = 'roles.delete';
    case ROLES_ASSIGN_PERMISSIONS = 'roles.assign_permissions';

    // Permissions
    case PERMISSIONS_VIEW = 'permissions.view';

    // Warehouses
    case WAREHOUSES_VIEW = 'warehouses.view';
    case WAREHOUSES_CREATE = 'warehouses.create';
    case WAREHOUSES_UPDATE = 'warehouses.update';
    case WAREHOUSES_DELETE = 'warehouses.delete';
    case WAREHOUSES_RESTORE = 'warehouses.restore';
    case WAREHOUSES_ASSIGN_USERS = 'warehouses.assign_users';

    // Company
    case COMPANY_VIEW = 'company.view';
    case COMPANY_UPDATE = 'company.update';

    // Settings
    case SETTINGS_VIEW = 'settings.view';
    case SETTINGS_UPDATE = 'settings.update';

    // Audit
    case AUDIT_LOGS_VIEW = 'audit_logs.view';

    // Reports
    case REPORTS_VIEW = 'reports.view';
    case REPORTS_EXPORT = 'reports.export';
}
