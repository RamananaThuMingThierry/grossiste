<?php

namespace App\Providers;

use App\Enums\RoleEnum;
use App\Interfaces\AdminSettingsInterface;
use App\Interfaces\AuditLogInterface;
use App\Interfaces\AuthInterface;
use App\Interfaces\BrandManagementInterface;
use App\Interfaces\CategoryManagementInterface;
use App\Interfaces\GoodsReceiptManagementInterface;
use App\Interfaces\PackagingAlertManagementInterface;
use App\Interfaces\PackagingDashboardManagementInterface;
use App\Interfaces\PackagingDepositLedgerManagementInterface;
use App\Interfaces\PackagingInventoryManagementInterface;
use App\Interfaces\PackagingManagementInterface;
use App\Interfaces\PackagingMovementManagementInterface;
use App\Interfaces\PackagingReportManagementInterface;
use App\Interfaces\PackagingStockManagementInterface;
use App\Interfaces\PackagingTypeManagementInterface;
use App\Interfaces\PaymentMethodManagementInterface;
use App\Interfaces\PurchaseDashboardManagementInterface;
use App\Interfaces\PurchaseOrderManagementInterface;
use App\Interfaces\StockAlertManagementInterface;
use App\Interfaces\StockReportManagementInterface;
use App\Interfaces\SupplierAddressManagementInterface;
use App\Interfaces\SupplierContactManagementInterface;
use App\Interfaces\SupplierCreditNoteManagementInterface;
use App\Interfaces\SupplierDocumentManagementInterface;
use App\Interfaces\SupplierInvoiceManagementInterface;
use App\Interfaces\SupplierManagementInterface;
use App\Interfaces\SupplierPaymentManagementInterface;
use App\Interfaces\SupplierReportManagementInterface;
use App\Interfaces\SupplierReturnManagementInterface;
use App\Interfaces\UnitManagementInterface;
use App\Interfaces\UserManagementInterface;
use App\Interfaces\WarehouseManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Packaging;
use App\Models\PackagingType;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductPackaging;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierAddress;
use App\Models\SupplierContact;
use App\Models\SupplierCreditNote;
use App\Models\SupplierCreditNoteItem;
use App\Models\SupplierDocument;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseUser;
use App\Observers\ActivityLogObserver;
use App\Repositories\AdminSettingsRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\AuthRepository;
use App\Repositories\BrandManagementRepository;
use App\Repositories\CategoryManagementRepository;
use App\Repositories\GoodsReceiptManagementRepository;
use App\Repositories\PackagingAlertManagementRepository;
use App\Repositories\PackagingDashboardManagementRepository;
use App\Repositories\PackagingDepositLedgerManagementRepository;
use App\Repositories\PackagingInventoryManagementRepository;
use App\Repositories\PackagingManagementRepository;
use App\Repositories\PackagingMovementManagementRepository;
use App\Repositories\PackagingReportManagementRepository;
use App\Repositories\PackagingStockManagementRepository;
use App\Repositories\PackagingTypeManagementRepository;
use App\Repositories\PaymentMethodManagementRepository;
use App\Repositories\PurchaseDashboardManagementRepository;
use App\Repositories\PurchaseOrderManagementRepository;
use App\Repositories\StockAlertManagementRepository;
use App\Repositories\StockReportManagementRepository;
use App\Repositories\SupplierAddressManagementRepository;
use App\Repositories\SupplierContactManagementRepository;
use App\Repositories\SupplierCreditNoteManagementRepository;
use App\Repositories\SupplierDocumentManagementRepository;
use App\Repositories\SupplierInvoiceManagementRepository;
use App\Repositories\SupplierManagementRepository;
use App\Repositories\SupplierPaymentManagementRepository;
use App\Repositories\SupplierReportManagementRepository;
use App\Repositories\SupplierReturnManagementRepository;
use App\Repositories\UnitManagementRepository;
use App\Repositories\UserManagementRepository;
use App\Repositories\WarehouseManagementRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminSettingsInterface::class, AdminSettingsRepository::class);
        $this->app->bind(AuditLogInterface::class, AuditLogRepository::class);
        $this->app->bind(AuthInterface::class, AuthRepository::class);
        $this->app->bind(CategoryManagementInterface::class, CategoryManagementRepository::class);
        $this->app->bind(PackagingTypeManagementInterface::class, PackagingTypeManagementRepository::class);
        $this->app->bind(PaymentMethodManagementInterface::class, PaymentMethodManagementRepository::class);
        $this->app->bind(PackagingManagementInterface::class, PackagingManagementRepository::class);
        $this->app->bind(PackagingStockManagementInterface::class, PackagingStockManagementRepository::class);
        $this->app->bind(PackagingMovementManagementInterface::class, PackagingMovementManagementRepository::class);
        $this->app->bind(PackagingInventoryManagementInterface::class, PackagingInventoryManagementRepository::class);
        $this->app->bind(PackagingDepositLedgerManagementInterface::class, PackagingDepositLedgerManagementRepository::class);
        $this->app->bind(PackagingAlertManagementInterface::class, PackagingAlertManagementRepository::class);
        $this->app->bind(StockAlertManagementInterface::class, StockAlertManagementRepository::class);
        $this->app->bind(StockReportManagementInterface::class, StockReportManagementRepository::class);
        $this->app->bind(SupplierManagementInterface::class, SupplierManagementRepository::class);
        $this->app->bind(SupplierContactManagementInterface::class, SupplierContactManagementRepository::class);
        $this->app->bind(SupplierAddressManagementInterface::class, SupplierAddressManagementRepository::class);
        $this->app->bind(SupplierDocumentManagementInterface::class, SupplierDocumentManagementRepository::class);
        $this->app->bind(PurchaseOrderManagementInterface::class, PurchaseOrderManagementRepository::class);
        $this->app->bind(PurchaseDashboardManagementInterface::class, PurchaseDashboardManagementRepository::class);
        $this->app->bind(GoodsReceiptManagementInterface::class, GoodsReceiptManagementRepository::class);
        $this->app->bind(SupplierInvoiceManagementInterface::class, SupplierInvoiceManagementRepository::class);
        $this->app->bind(SupplierPaymentManagementInterface::class, SupplierPaymentManagementRepository::class);
        $this->app->bind(SupplierReturnManagementInterface::class, SupplierReturnManagementRepository::class);
        $this->app->bind(SupplierReportManagementInterface::class, SupplierReportManagementRepository::class);
        $this->app->bind(SupplierCreditNoteManagementInterface::class, SupplierCreditNoteManagementRepository::class);
        $this->app->bind(PackagingDashboardManagementInterface::class, PackagingDashboardManagementRepository::class);
        $this->app->bind(PackagingReportManagementInterface::class, PackagingReportManagementRepository::class);
        $this->app->bind(BrandManagementInterface::class, BrandManagementRepository::class);
        $this->app->bind(UserManagementInterface::class, UserManagementRepository::class);
        $this->app->bind(UnitManagementInterface::class, UnitManagementRepository::class);
        $this->app->bind(WarehouseManagementInterface::class, WarehouseManagementRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(static fn (User $user): ?bool => $user->hasRole(RoleEnum::SUPER_ADMIN->value) ? true : null);

        User::observe(ActivityLogObserver::class);
        Warehouse::observe(ActivityLogObserver::class);
        WarehouseUser::observe(ActivityLogObserver::class);
        Role::observe(ActivityLogObserver::class);
        RoleHasPermission::observe(ActivityLogObserver::class);
        CompanySetting::observe(ActivityLogObserver::class);
        Category::observe(ActivityLogObserver::class);
        Brand::observe(ActivityLogObserver::class);
        Unit::observe(ActivityLogObserver::class);
        PackagingType::observe(ActivityLogObserver::class);
        PaymentMethod::observe(ActivityLogObserver::class);
        Packaging::observe(ActivityLogObserver::class);
        Product::observe(ActivityLogObserver::class);
        ProductBarcode::observe(ActivityLogObserver::class);
        ProductImage::observe(ActivityLogObserver::class);
        ProductPackaging::observe(ActivityLogObserver::class);
        ProductPrice::observe(ActivityLogObserver::class);
        ProductUnit::observe(ActivityLogObserver::class);
        Stock::observe(ActivityLogObserver::class);
        StockAdjustment::observe(ActivityLogObserver::class);
        StockAdjustmentItem::observe(ActivityLogObserver::class);
        StockInventory::observe(ActivityLogObserver::class);
        StockInventoryItem::observe(ActivityLogObserver::class);
        StockMovement::observe(ActivityLogObserver::class);
        Supplier::observe(ActivityLogObserver::class);
        SupplierContact::observe(ActivityLogObserver::class);
        SupplierAddress::observe(ActivityLogObserver::class);
        SupplierDocument::observe(ActivityLogObserver::class);
        PurchaseOrder::observe(ActivityLogObserver::class);
        PurchaseOrderItem::observe(ActivityLogObserver::class);
        GoodsReceipt::observe(ActivityLogObserver::class);
        GoodsReceiptItem::observe(ActivityLogObserver::class);
        SupplierInvoice::observe(ActivityLogObserver::class);
        SupplierInvoiceItem::observe(ActivityLogObserver::class);
        SupplierPayment::observe(ActivityLogObserver::class);
        SupplierPaymentAllocation::observe(ActivityLogObserver::class);
        SupplierReturn::observe(ActivityLogObserver::class);
        SupplierReturnItem::observe(ActivityLogObserver::class);
        SupplierCreditNote::observe(ActivityLogObserver::class);
        SupplierCreditNoteItem::observe(ActivityLogObserver::class);
    }
}
