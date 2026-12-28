<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le DatabaseSeeder contient des donnees de demonstration et ne peut pas etre execute en production.');
        }

        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            CashRegisterPermissionSeeder::class,
            CashMovementTypePermissionSeeder::class,
            CashMovementPermissionSeeder::class,
            CashSessionCountPermissionSeeder::class,
            CashDenominationPermissionSeeder::class,
            CashDenominationSeeder::class,
            CustomerTypePermissionSeeder::class,
            CustomerGroupPermissionSeeder::class,
            CustomerPermissionSeeder::class,
            SupplierPermissionSeeder::class,
            PurchaseOrderPermissionSeeder::class,
            SalesOrderPermissionSeeder::class,
            DeliveryNotePermissionSeeder::class,
            CustomerInvoicePermissionSeeder::class,
            CustomerPaymentPermissionSeeder::class,
            CustomerReturnPermissionSeeder::class,
            GoodsReceiptPermissionSeeder::class,
            SupplierInvoicePermissionSeeder::class,
            SupplierPaymentPermissionSeeder::class,
            SupplierReturnPermissionSeeder::class,
            SupplierCreditNotePermissionSeeder::class,
            PaymentMethodPermissionSeeder::class,
            PackagingStockPermissionSeeder::class,
            PackagingMovementPermissionSeeder::class,
            PackagingInventoryPermissionSeeder::class,
            PackagingDepositLedgerPermissionSeeder::class,
            PackagingAlertPermissionSeeder::class,
            PackagingDashboardPermissionSeeder::class,
            PackagingReportPermissionSeeder::class,
            CompanySettingsSeeder::class,
            CustomerTypeSeeder::class,
            CustomerGroupSeeder::class,
            CustomerSeeder::class,
            CustomerAddressSeeder::class,
            PaymentMethodSeeder::class,
            UserSeeder::class,
            CustomerDocumentSeeder::class,
            CustomerAccountSeeder::class,
            CustomerAccountMovementSeeder::class,
            WarehouseSeeder::class,
            WarehouseUserSeeder::class,
            CashRegisterSeeder::class,
            CashRegisterUserSeeder::class,
            SalesOrderSeeder::class,
            PurchaseOrderSeeder::class,
            SupplierInvoiceSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            UnitSeeder::class,
            ProductSeeder::class,
            DeliveryNoteSeeder::class,
            CustomerInvoiceSeeder::class,
            PackagingTypeSeeder::class,
            PackagingSeeder::class,
            PackagingDepositLedgerSeeder::class,
            PackagingStockSeeder::class,
            PackagingMovementSeeder::class,
            PackagingInventorySeeder::class,
            PackagingInventoryItemSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
