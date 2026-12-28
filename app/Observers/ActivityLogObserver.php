<?php

namespace App\Observers;

use App\Models\Brand;
use App\Models\CashDenomination;
use App\Models\CashMovement;
use App\Models\CashMovementType;
use App\Models\CashRegister;
use App\Models\CashRegisterUser;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use App\Models\CashSessionCountItem;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;
use App\Models\CustomerAddress;
use App\Models\CustomerContact;
use App\Models\CustomerDocument;
use App\Models\CustomerGroup;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceItem;
use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Models\CustomerType;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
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
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierAddress;
use App\Models\SupplierContact;
use App\Models\SupplierDocument;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseUser;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogObserver
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function created(Model $model): void
    {
        $this->logModelActivity($model, 'create', array_keys($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        if ($model instanceof ProductBarcode && $model->wasChanged('deleted_at') && ! $model->trashed()) {
            return;
        }

        $changedFields = array_values(array_diff(
            array_keys($model->getChanges()),
            ['created_at', 'updated_at', 'last_login_at'],
        ));

        if ($changedFields === []) {
            return;
        }

        $this->logModelActivity($model, 'update', $changedFields);
    }

    public function deleted(Model $model): void
    {
        $this->logModelActivity($model, 'delete');
    }

    public function restored(Model $model): void
    {
        $this->logModelActivity($model, 'restore');
    }

    /** @param list<string> $changedFields */
    private function logModelActivity(Model $model, string $verb, array $changedFields = []): void
    {
        $resource = match ($model::class) {
            User::class => 'users',
            Warehouse::class => 'warehouses',
            Role::class => 'roles',
            CompanySetting::class => 'company_settings',
            CashRegister::class => 'cash_registers',
            CashMovementType::class => 'cash_movement_types',
            CashDenomination::class => 'cash_denominations',
            CashMovement::class => 'cash_movements',
            CashRegisterUser::class => 'cash_register_users',
            CashSession::class => 'cash_sessions',
            CashSessionCount::class => 'cash_session_counts',
            CashSessionCountItem::class => 'cash_session_counts',
            Category::class => 'categories',
            CustomerType::class => 'customer_types',
            CustomerGroup::class => 'customer_groups',
            Customer::class => 'customers',
            CustomerContact::class => 'customers',
            CustomerAddress::class => 'customers',
            CustomerDocument::class => 'customers',
            CustomerInvoice::class => 'customer_invoices',
            CustomerInvoiceItem::class => 'customer_invoices',
            CustomerPayment::class => 'customer_payments',
            CustomerPaymentAllocation::class => 'customer_payments',
            CustomerReturn::class => 'customer_returns',
            CustomerReturnItem::class => 'customer_returns',
            CustomerAccount::class => 'customer_accounts',
            CustomerAccountMovement::class => 'customer_account_movements',
            Brand::class => 'brands',
            Unit::class => 'units',
            PackagingType::class => 'packaging_types',
            PaymentMethod::class => 'payment_methods',
            Supplier::class => 'suppliers',
            SupplierContact::class => 'suppliers',
            SupplierAddress::class => 'suppliers',
            SupplierDocument::class => 'suppliers',
            PurchaseOrder::class => 'purchase_orders',
            PurchaseOrderItem::class => 'purchase_orders',
            SalesOrder::class => 'sales_orders',
            SalesOrderItem::class => 'sales_orders',
            DeliveryNote::class => 'delivery_notes',
            DeliveryNoteItem::class => 'delivery_notes',
            Packaging::class => 'packagings',
            Product::class => 'products',
            ProductBarcode::class => 'product_barcodes',
            ProductImage::class => 'product_images',
            ProductPackaging::class => 'product_packagings',
            ProductPrice::class => 'product_prices',
            ProductUnit::class => 'product_units',
            Stock::class => 'stocks',
            StockAdjustment::class => 'stock_adjustments',
            StockAdjustmentItem::class => 'stock_adjustment_items',
            StockInventory::class => 'stock_inventories',
            StockInventoryItem::class => 'stock_inventory_items',
            StockMovement::class => 'stock_movements',
            WarehouseUser::class => 'warehouses',
            RoleHasPermission::class => 'roles',
            default => null,
        };

        if ($resource === null) {
            return;
        }

        $request = request();
        if (! $request instanceof Request) {
            return;
        }

        $isWarehouseUser = $model instanceof WarehouseUser;
        $isRolePermission = $model instanceof RoleHasPermission;
        $action = match (true) {
            $isWarehouseUser => 'warehouses.'.($verb === 'delete' ? 'remove_user' : 'assign_users'),
            $isRolePermission => 'roles.assign_permissions',
            default => $resource.'.'.$verb,
        };
        $entityId = match (true) {
            $isWarehouseUser => $model->warehouse_id,
            $isRolePermission => $model->role_id,
            default => $model->getKey(),
        };
        $entityType = match (true) {
            $isWarehouseUser => Warehouse::class,
            $isRolePermission => Role::class,
            default => $model::class,
        };
        $metadata = match (true) {
            $isWarehouseUser => ['user_id' => $model->user_id, 'changed_fields' => $changedFields],
            $isRolePermission => ['permission_id' => $model->permission_id],
            default => ['changed_fields' => $changedFields],
        };

        $this->auditLogService->logSuccess(
            $request,
            $action,
            'Opération effectuée : '.$action,
            auth()->user(),
            $entityType,
            $entityId,
            null,
            array_filter($metadata, fn (mixed $value): bool => $value !== [] && $value !== null),
        );
    }
}
