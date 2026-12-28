<?php

namespace App\Enums;

enum PermissionEnum: string
{
    // Dashboard
    case DASHBOARD_VIEW = 'dashboard.view';

    // Customer types
    case CustomerTypesView = 'customer_types.view';
    case CustomerTypesCreate = 'customer_types.create';
    case CustomerTypesUpdate = 'customer_types.update';
    case CustomerTypesDelete = 'customer_types.delete';
    case CustomerTypesRestore = 'customer_types.restore';

    // Customer groups
    case CustomerGroupsView = 'customer_groups.view';
    case CustomerGroupsCreate = 'customer_groups.create';
    case CustomerGroupsUpdate = 'customer_groups.update';
    case CustomerGroupsDelete = 'customer_groups.delete';
    case CustomerGroupsRestore = 'customer_groups.restore';

    // Customers
    case CustomersView = 'customers.view';
    case CustomersCreate = 'customers.create';
    case CustomersUpdate = 'customers.update';
    case CustomersDelete = 'customers.delete';
    case CustomersRestore = 'customers.restore';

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

    // Categories
    case CATEGORIES_VIEW = 'categories.view';
    case CATEGORIES_CREATE = 'categories.create';
    case CATEGORIES_UPDATE = 'categories.update';
    case CATEGORIES_DELETE = 'categories.delete';
    case CATEGORIES_RESTORE = 'categories.restore';

    // Brands
    case BRANDS_VIEW = 'brands.view';
    case BRANDS_CREATE = 'brands.create';
    case BRANDS_UPDATE = 'brands.update';
    case BRANDS_DELETE = 'brands.delete';
    case BRANDS_RESTORE = 'brands.restore';

    // Units
    case UNITS_VIEW = 'units.view';
    case UNITS_CREATE = 'units.create';
    case UNITS_UPDATE = 'units.update';
    case UNITS_DELETE = 'units.delete';
    case UNITS_RESTORE = 'units.restore';

    // Packaging types
    case PACKAGING_TYPES_VIEW = 'packaging_types.view';
    case PACKAGING_TYPES_CREATE = 'packaging_types.create';
    case PACKAGING_TYPES_UPDATE = 'packaging_types.update';
    case PACKAGING_TYPES_DELETE = 'packaging_types.delete';
    case PACKAGING_TYPES_RESTORE = 'packaging_types.restore';

    // Packagings
    case PACKAGINGS_VIEW = 'packagings.view';
    case PACKAGINGS_CREATE = 'packagings.create';
    case PACKAGINGS_UPDATE = 'packagings.update';
    case PACKAGINGS_DELETE = 'packagings.delete';
    case PACKAGINGS_RESTORE = 'packagings.restore';

    // Company
    case COMPANY_VIEW = 'company.view';
    case COMPANY_UPDATE = 'company.update';

    // Payment methods
    case PaymentMethodsView = 'payment_methods.view';
    case PaymentMethodsCreate = 'payment_methods.create';
    case PaymentMethodsUpdate = 'payment_methods.update';
    case PaymentMethodsDelete = 'payment_methods.delete';

    // Suppliers
    case SuppliersView = 'suppliers.view';
    case SuppliersCreate = 'suppliers.create';
    case SuppliersUpdate = 'suppliers.update';
    case SuppliersDelete = 'suppliers.delete';
    case SuppliersRestore = 'suppliers.restore';

    // Purchase orders
    case PurchaseOrdersView = 'purchase_orders.view';
    case PurchaseOrdersCreate = 'purchase_orders.create';
    case PurchaseOrdersUpdate = 'purchase_orders.update';
    case PurchaseOrdersValidate = 'purchase_orders.validate';
    case PurchaseOrdersCancel = 'purchase_orders.cancel';

    // Sales orders
    case SalesOrdersView = 'sales_orders.view';
    case SalesOrdersCreate = 'sales_orders.create';
    case SalesOrdersUpdate = 'sales_orders.update';
    case SalesOrdersValidate = 'sales_orders.validate';
    case SalesOrdersCancel = 'sales_orders.cancel';

    // Delivery notes
    case DeliveryNotesView = 'delivery_notes.view';
    case DeliveryNotesCreate = 'delivery_notes.create';
    case DeliveryNotesUpdate = 'delivery_notes.update';
    case DeliveryNotesValidate = 'delivery_notes.validate';
    case DeliveryNotesCancel = 'delivery_notes.cancel';

    // Customer invoices
    case CustomerInvoicesView = 'customer_invoices.view';
    case CustomerInvoicesCreate = 'customer_invoices.create';
    case CustomerInvoicesUpdate = 'customer_invoices.update';
    case CustomerInvoicesValidate = 'customer_invoices.validate';
    case CustomerInvoicesCancel = 'customer_invoices.cancel';

    // Customer payments
    case CustomerPaymentsView = 'customer_payments.view';
    case CustomerPaymentsCreate = 'customer_payments.create';
    case CustomerPaymentsUpdate = 'customer_payments.update';
    case CustomerPaymentsValidate = 'customer_payments.validate';
    case CustomerPaymentsCancel = 'customer_payments.cancel';

    // Customer returns
    case CustomerReturnsView = 'customer_returns.view';
    case CustomerReturnsCreate = 'customer_returns.create';
    case CustomerReturnsUpdate = 'customer_returns.update';
    case CustomerReturnsVerify = 'customer_returns.verify';
    case CustomerReturnsCancel = 'customer_returns.cancel';

    // Goods receipts
    case GoodsReceiptsView = 'goods_receipts.view';
    case GoodsReceiptsCreate = 'goods_receipts.create';
    case GoodsReceiptsUpdate = 'goods_receipts.update';
    case GoodsReceiptsVerify = 'goods_receipts.verify';
    case GoodsReceiptsCancel = 'goods_receipts.cancel';

    // Supplier invoices
    case SupplierInvoicesView = 'supplier_invoices.view';
    case SupplierInvoicesCreate = 'supplier_invoices.create';
    case SupplierInvoicesUpdate = 'supplier_invoices.update';
    case SupplierInvoicesValidate = 'supplier_invoices.validate';
    case SupplierInvoicesCancel = 'supplier_invoices.cancel';

    // Supplier payments
    case SupplierPaymentsView = 'supplier_payments.view';
    case SupplierPaymentsCreate = 'supplier_payments.create';
    case SupplierPaymentsUpdate = 'supplier_payments.update';
    case SupplierPaymentsValidate = 'supplier_payments.validate';
    case SupplierPaymentsCancel = 'supplier_payments.cancel';

    // Supplier returns
    case SupplierReturnsView = 'supplier_returns.view';
    case SupplierReturnsCreate = 'supplier_returns.create';
    case SupplierReturnsUpdate = 'supplier_returns.update';
    case SupplierReturnsVerify = 'supplier_returns.verify';
    case SupplierReturnsCancel = 'supplier_returns.cancel';

    // Supplier credit notes
    case SupplierCreditNotesView = 'supplier_credit_notes.view';
    case SupplierCreditNotesCreate = 'supplier_credit_notes.create';
    case SupplierCreditNotesUpdate = 'supplier_credit_notes.update';
    case SupplierCreditNotesValidate = 'supplier_credit_notes.validate';
    case SupplierCreditNotesCancel = 'supplier_credit_notes.cancel';

    // Settings
    case SETTINGS_VIEW = 'settings.view';
    case SETTINGS_UPDATE = 'settings.update';

    // Audit
    case AUDIT_LOGS_VIEW = 'audit_logs.view';

    // Cash registers
    case CashRegistersView = 'cash_registers.view';
    case CashRegistersCreate = 'cash_registers.create';
    case CashRegistersUpdate = 'cash_registers.update';
    case CashRegistersDelete = 'cash_registers.delete';
    case CashRegistersRestore = 'cash_registers.restore';
    case CashRegistersAssignUsers = 'cash_registers.assign_users';

    // Cash sessions
    case CashSessionsView = 'cash_sessions.view';
    case CashSessionsOpen = 'cash_sessions.open';
    case CashSessionsClose = 'cash_sessions.close';
    case CashSessionsValidate = 'cash_sessions.validate';
    case CashSessionsCancel = 'cash_sessions.cancel';

    // Cash session counts
    case CashSessionCountsView = 'cash_session_counts.view';
    case CashSessionCountsCreate = 'cash_session_counts.create';
    case CashSessionCountsVerify = 'cash_session_counts.verify';

    // Cash denominations
    case CashDenominationsView = 'cash_denominations.view';
    case CashDenominationsCreate = 'cash_denominations.create';
    case CashDenominationsUpdate = 'cash_denominations.update';
    case CashDenominationsDelete = 'cash_denominations.delete';

    // Cash movement types
    case CashMovementTypesView = 'cash_movement_types.view';
    case CashMovementTypesCreate = 'cash_movement_types.create';
    case CashMovementTypesUpdate = 'cash_movement_types.update';
    case CashMovementTypesDelete = 'cash_movement_types.delete';

    // Cash movements
    case CashMovementsView = 'cash_movements.view';
    case CashMovementsCreate = 'cash_movements.create';
    case CashMovementsReverse = 'cash_movements.reverse';

    // Reports
    case REPORTS_VIEW = 'reports.view';
    case REPORTS_EXPORT = 'reports.export';

    // Tableau de bord
    case PACKAGING_DASHBOARD_VIEW = 'packaging.dashboard.view';

    // Stocks
    case PACKAGING_STOCKS_VIEW = 'packaging.stocks.view';
    case PACKAGING_STOCKS_EXPORT = 'packaging.stocks.export';

    // Mouvements
    case PACKAGING_MOVEMENTS_VIEW = 'packaging.movements.view';
    case PACKAGING_MOVEMENTS_EXPORT = 'packaging.movements.export';

    // Inventaires
    case PACKAGING_INVENTORIES_VIEW = 'packaging.inventories.view';
    case PACKAGING_INVENTORIES_CREATE = 'packaging.inventories.create';
    case PACKAGING_INVENTORIES_UPDATE = 'packaging.inventories.update';
    case PACKAGING_INVENTORIES_COUNT = 'packaging.inventories.count';
    case PACKAGING_INVENTORIES_VALIDATE = 'packaging.inventories.validate';
    case PACKAGING_INVENTORIES_CANCEL = 'packaging.inventories.cancel';
    case PACKAGING_INVENTORIES_EXPORT = 'packaging.inventories.export';

    // Registre comptable
    case PACKAGING_DEPOSITS_VIEW = 'packaging.deposits.view';
    case PACKAGING_DEPOSITS_EXPORT = 'packaging.deposits.export';

    // Historique des valeurs
    case PACKAGING_DEPOSIT_HISTORIES_VIEW = 'packaging.deposit-histories.view';

    // Alertes et rapports
    case PACKAGING_ALERTS_VIEW = 'packaging.alerts.view';
    case PACKAGING_REPORTS_VIEW = 'packaging.reports.view';
    case PACKAGING_REPORTS_EXPORT = 'packaging.reports.export';
}
