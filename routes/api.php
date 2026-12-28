<?php

use App\Http\Controllers\Api\V1\AccountProfileController;
use App\Http\Controllers\Api\V1\AdminSettingsController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrandManagementController;
use App\Http\Controllers\Api\V1\CashDenominationManagementController;
use App\Http\Controllers\Api\V1\CashMovementManagementController;
use App\Http\Controllers\Api\V1\CashMovementTypeManagementController;
use App\Http\Controllers\Api\V1\CashRegisterManagementController;
use App\Http\Controllers\Api\V1\CashSessionCountManagementController;
use App\Http\Controllers\Api\V1\CashSessionManagementController;
use App\Http\Controllers\Api\V1\CategoryManagementController;
use App\Http\Controllers\Api\V1\CustomerAccountManagementController;
use App\Http\Controllers\Api\V1\CustomerDocumentManagementController;
use App\Http\Controllers\Api\V1\CustomerGroupManagementController;
use App\Http\Controllers\Api\V1\CustomerInvoiceManagementController;
use App\Http\Controllers\Api\V1\CustomerManagementController;
use App\Http\Controllers\Api\V1\CustomerPaymentManagementController;
use App\Http\Controllers\Api\V1\CustomerReturnManagementController;
use App\Http\Controllers\Api\V1\CustomerTypeManagementController;
use App\Http\Controllers\Api\V1\DeliveryNoteManagementController;
use App\Http\Controllers\Api\V1\GoodsReceiptManagementController;
use App\Http\Controllers\Api\V1\PackagingAlertManagementController;
use App\Http\Controllers\Api\V1\PackagingDashboardManagementController;
use App\Http\Controllers\Api\V1\PackagingDepositLedgerManagementController;
use App\Http\Controllers\Api\V1\PackagingInventoryManagementController;
use App\Http\Controllers\Api\V1\PackagingManagementController;
use App\Http\Controllers\Api\V1\PackagingMovementManagementController;
use App\Http\Controllers\Api\V1\PackagingReportManagementController;
use App\Http\Controllers\Api\V1\PackagingStockManagementController;
use App\Http\Controllers\Api\V1\PackagingTypeManagementController;
use App\Http\Controllers\Api\V1\PaymentMethodManagementController;
use App\Http\Controllers\Api\V1\PurchaseDashboardManagementController;
use App\Http\Controllers\Api\V1\PurchaseOrderManagementController;
use App\Http\Controllers\Api\V1\SalesOrderManagementController;
use App\Http\Controllers\Api\V1\StockAlertManagementController;
use App\Http\Controllers\Api\V1\StockReportManagementController;
use App\Http\Controllers\Api\V1\SupplierAddressManagementController;
use App\Http\Controllers\Api\V1\SupplierContactManagementController;
use App\Http\Controllers\Api\V1\SupplierCreditNoteManagementController;
use App\Http\Controllers\Api\V1\SupplierDocumentManagementController;
use App\Http\Controllers\Api\V1\SupplierInvoiceManagementController;
use App\Http\Controllers\Api\V1\SupplierManagementController;
use App\Http\Controllers\Api\V1\SupplierPaymentManagementController;
use App\Http\Controllers\Api\V1\SupplierReportManagementController;
use App\Http\Controllers\Api\V1\SupplierReturnManagementController;
use App\Http\Controllers\Api\V1\UnitManagementController;
use App\Http\Controllers\Api\V1\UserManagementController;
use App\Http\Controllers\Api\V1\WarehouseManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/account/profile', [AccountProfileController::class, 'show']);
    Route::put('/account/profile', [AccountProfileController::class, 'update']);
});

Route::middleware('auth:sanctum')->prefix('admin/settings')->group(function (): void {
    Route::get('/company', [AdminSettingsController::class, 'showCompany'])
        ->middleware('permission:company.view');
    Route::put('/company', [AdminSettingsController::class, 'updateCompany'])
        ->middleware('permission:company.update');

    Route::get('/roles', [AdminSettingsController::class, 'roles'])
        ->middleware('permission:roles.view');
    Route::post('/roles', [AdminSettingsController::class, 'storeRole'])
        ->middleware('permission:roles.create');
    Route::put('/roles', [AdminSettingsController::class, 'updateRole'])
        ->middleware('permission:roles.update');
    Route::delete('/roles', [AdminSettingsController::class, 'destroyRole'])
        ->middleware('permission:roles.delete');

    Route::get('/permissions', [AdminSettingsController::class, 'permissions'])
        ->middleware('permission:permissions.view');

    Route::get('/payment-methods', [PaymentMethodManagementController::class, 'index'])
        ->middleware('permission:payment_methods.view');
    Route::post('/payment-methods', [PaymentMethodManagementController::class, 'store'])
        ->middleware('permission:payment_methods.create');
    Route::put('/payment-methods', [PaymentMethodManagementController::class, 'update'])
        ->middleware('permission:payment_methods.update');
    Route::delete('/payment-methods', [PaymentMethodManagementController::class, 'destroy'])
        ->middleware('permission:payment_methods.delete');
});

Route::middleware('auth:sanctum')->prefix('admin/purchase-dashboard')->group(function (): void {
    Route::get('/', [PurchaseDashboardManagementController::class, 'index'])
        ->middleware('permission:purchase_orders.view');
});

Route::middleware('auth:sanctum')->prefix('admin/suppliers')->group(function (): void {
    Route::get('/details', [SupplierManagementController::class, 'details'])->middleware('permission:suppliers.view');
    Route::post('/contacts', [SupplierContactManagementController::class, 'store'])->middleware('permission:suppliers.update');
    Route::put('/contacts', [SupplierContactManagementController::class, 'update'])->middleware('permission:suppliers.update');
    Route::delete('/contacts', [SupplierContactManagementController::class, 'destroy'])->middleware('permission:suppliers.delete');
    Route::post('/addresses', [SupplierAddressManagementController::class, 'store'])->middleware('permission:suppliers.update');
    Route::put('/addresses', [SupplierAddressManagementController::class, 'update'])->middleware('permission:suppliers.update');
    Route::delete('/addresses', [SupplierAddressManagementController::class, 'destroy'])->middleware('permission:suppliers.delete');
    Route::get('/documents/download', [SupplierDocumentManagementController::class, 'download'])->middleware('permission:suppliers.view');
    Route::post('/documents', [SupplierDocumentManagementController::class, 'store'])->middleware('permission:suppliers.update');
    Route::put('/documents', [SupplierDocumentManagementController::class, 'update'])->middleware('permission:suppliers.update');
    Route::delete('/documents', [SupplierDocumentManagementController::class, 'destroy'])->middleware('permission:suppliers.delete');
    Route::get('/', [SupplierManagementController::class, 'index'])->middleware('permission:suppliers.view');
    Route::post('/', [SupplierManagementController::class, 'store'])->middleware('permission:suppliers.create');
    Route::put('/', [SupplierManagementController::class, 'update'])->middleware('permission:suppliers.update');
    Route::delete('/', [SupplierManagementController::class, 'destroy'])->middleware('permission:suppliers.delete');
    Route::post('/restore', [SupplierManagementController::class, 'restore'])->middleware('permission:suppliers.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/purchase-orders')->group(function (): void {
    Route::get('/options', [PurchaseOrderManagementController::class, 'options'])
        ->middleware('permission:purchase_orders.create|purchase_orders.update');
    Route::get('/products', [PurchaseOrderManagementController::class, 'products'])
        ->middleware('permission:purchase_orders.create|purchase_orders.update');
    Route::get('/details', [PurchaseOrderManagementController::class, 'details'])
        ->middleware('permission:purchase_orders.view');
    Route::post('/validate', [PurchaseOrderManagementController::class, 'validateOrder'])
        ->middleware('permission:purchase_orders.validate');
    Route::post('/cancel', [PurchaseOrderManagementController::class, 'cancel'])
        ->middleware('permission:purchase_orders.cancel');
    Route::get('/', [PurchaseOrderManagementController::class, 'index'])
        ->middleware('permission:purchase_orders.view');
    Route::post('/', [PurchaseOrderManagementController::class, 'store'])
        ->middleware('permission:purchase_orders.create');
    Route::put('/', [PurchaseOrderManagementController::class, 'update'])
        ->middleware('permission:purchase_orders.update');
});

Route::middleware('auth:sanctum')->prefix('admin/sales-orders')->group(function (): void {
    Route::get('/products', [SalesOrderManagementController::class, 'products'])
        ->middleware('permission:sales_orders.create|sales_orders.update');
    Route::get('/options', [SalesOrderManagementController::class, 'options'])
        ->middleware('permission:sales_orders.create|sales_orders.update');
    Route::get('/details', [SalesOrderManagementController::class, 'details'])
        ->middleware('permission:sales_orders.view');
    Route::post('/validate', [SalesOrderManagementController::class, 'validateOrder'])
        ->middleware('permission:sales_orders.validate');
    Route::post('/cancel', [SalesOrderManagementController::class, 'cancel'])
        ->middleware('permission:sales_orders.cancel');
    Route::get('/', [SalesOrderManagementController::class, 'index'])
        ->middleware('permission:sales_orders.view');
    Route::post('/', [SalesOrderManagementController::class, 'store'])
        ->middleware('permission:sales_orders.create');
    Route::put('/', [SalesOrderManagementController::class, 'update'])
        ->middleware('permission:sales_orders.update');
});

Route::middleware('auth:sanctum')->prefix('admin/delivery-notes')->group(function (): void {
    Route::get('/options', [DeliveryNoteManagementController::class, 'options'])
        ->middleware('permission:delivery_notes.create|delivery_notes.update');
    Route::get('/products', [DeliveryNoteManagementController::class, 'products'])
        ->middleware('permission:delivery_notes.create|delivery_notes.update');
    Route::get('/details', [DeliveryNoteManagementController::class, 'details'])
        ->middleware('permission:delivery_notes.view');
    Route::post('/validate', [DeliveryNoteManagementController::class, 'validateNote'])
        ->middleware('permission:delivery_notes.validate');
    Route::post('/cancel', [DeliveryNoteManagementController::class, 'cancel'])
        ->middleware('permission:delivery_notes.cancel');
    Route::get('/', [DeliveryNoteManagementController::class, 'index'])
        ->middleware('permission:delivery_notes.view');
    Route::post('/', [DeliveryNoteManagementController::class, 'store'])
        ->middleware('permission:delivery_notes.create');
    Route::put('/', [DeliveryNoteManagementController::class, 'update'])
        ->middleware('permission:delivery_notes.update');
});

Route::middleware('auth:sanctum')->prefix('admin/customer-invoices')->group(function (): void {
    Route::get('/options', [CustomerInvoiceManagementController::class, 'options'])->middleware('permission:customer_invoices.create|customer_invoices.update');
    Route::get('/products', [CustomerInvoiceManagementController::class, 'products'])->middleware('permission:customer_invoices.create|customer_invoices.update');
    Route::get('/sales-order-items', [CustomerInvoiceManagementController::class, 'salesOrderItems'])->middleware('permission:customer_invoices.create|customer_invoices.update');
    Route::get('/details', [CustomerInvoiceManagementController::class, 'details'])->middleware('permission:customer_invoices.view');
    Route::post('/validate', [CustomerInvoiceManagementController::class, 'validateInvoice'])->middleware('permission:customer_invoices.validate');
    Route::post('/cancel', [CustomerInvoiceManagementController::class, 'cancel'])->middleware('permission:customer_invoices.cancel');
    Route::get('/', [CustomerInvoiceManagementController::class, 'index'])->middleware('permission:customer_invoices.view');
    Route::post('/', [CustomerInvoiceManagementController::class, 'store'])->middleware('permission:customer_invoices.create');
    Route::put('/', [CustomerInvoiceManagementController::class, 'update'])->middleware('permission:customer_invoices.update');
});

Route::middleware('auth:sanctum')->prefix('admin/customer-payments')->group(function (): void {
    Route::get('/options', [CustomerPaymentManagementController::class, 'options'])->middleware('permission:customer_payments.create|customer_payments.update|cash_sessions.view');
    Route::get('/details', [CustomerPaymentManagementController::class, 'details'])->middleware('permission:customer_payments.view');
    Route::post('/validate', [CustomerPaymentManagementController::class, 'validatePayment'])->middleware('permission:customer_payments.validate');
    Route::post('/cancel', [CustomerPaymentManagementController::class, 'cancel'])->middleware('permission:customer_payments.cancel');
    Route::get('/', [CustomerPaymentManagementController::class, 'index'])->middleware('permission:customer_payments.view');
    Route::post('/', [CustomerPaymentManagementController::class, 'store'])->middleware('permission:customer_payments.create');
    Route::put('/', [CustomerPaymentManagementController::class, 'update'])->middleware('permission:customer_payments.update');
});

Route::middleware('auth:sanctum')->prefix('admin/customer-returns')->group(function (): void {
    Route::get('/options', [CustomerReturnManagementController::class, 'options'])->middleware('permission:customer_returns.create|customer_returns.update');
    Route::get('/details', [CustomerReturnManagementController::class, 'details'])->middleware('permission:customer_returns.view');
    Route::post('/verify', [CustomerReturnManagementController::class, 'verify'])->middleware('permission:customer_returns.verify');
    Route::post('/cancel', [CustomerReturnManagementController::class, 'cancel'])->middleware('permission:customer_returns.cancel');
    Route::get('/', [CustomerReturnManagementController::class, 'index'])->middleware('permission:customer_returns.view');
    Route::post('/', [CustomerReturnManagementController::class, 'store'])->middleware('permission:customer_returns.create');
    Route::put('/', [CustomerReturnManagementController::class, 'update'])->middleware('permission:customer_returns.update');
});

Route::middleware('auth:sanctum')->prefix('admin/goods-receipts')->group(function (): void {
    Route::get('/purchase-orders', [GoodsReceiptManagementController::class, 'purchaseOrders'])
        ->middleware('permission:goods_receipts.create|goods_receipts.update');
    Route::get('/details', [GoodsReceiptManagementController::class, 'details'])
        ->middleware('permission:goods_receipts.view');
    Route::post('/verify', [GoodsReceiptManagementController::class, 'verify'])
        ->middleware('permission:goods_receipts.verify');
    Route::post('/cancel', [GoodsReceiptManagementController::class, 'cancel'])
        ->middleware('permission:goods_receipts.cancel');
    Route::get('/', [GoodsReceiptManagementController::class, 'index'])
        ->middleware('permission:goods_receipts.view');
    Route::post('/', [GoodsReceiptManagementController::class, 'store'])
        ->middleware('permission:goods_receipts.create');
    Route::put('/', [GoodsReceiptManagementController::class, 'update'])
        ->middleware('permission:goods_receipts.update');
});

Route::middleware('auth:sanctum')->prefix('admin/supplier-invoices')->group(function (): void {
    Route::get('/options', [SupplierInvoiceManagementController::class, 'options'])->middleware('permission:supplier_invoices.create|supplier_invoices.update');
    Route::get('/purchase-order-items', [SupplierInvoiceManagementController::class, 'purchaseOrderItems'])->middleware('permission:supplier_invoices.create|supplier_invoices.update');
    Route::get('/details', [SupplierInvoiceManagementController::class, 'details'])->middleware('permission:supplier_invoices.view');
    Route::get('/pdf', [SupplierInvoiceManagementController::class, 'downloadPdf'])->middleware('permission:supplier_invoices.view');
    Route::post('/validate', [SupplierInvoiceManagementController::class, 'validateInvoice'])->middleware('permission:supplier_invoices.validate');
    Route::post('/cancel', [SupplierInvoiceManagementController::class, 'cancel'])->middleware('permission:supplier_invoices.cancel');
    Route::get('/', [SupplierInvoiceManagementController::class, 'index'])->middleware('permission:supplier_invoices.view');
    Route::post('/', [SupplierInvoiceManagementController::class, 'store'])->middleware('permission:supplier_invoices.create');
    Route::put('/', [SupplierInvoiceManagementController::class, 'update'])->middleware('permission:supplier_invoices.update');
});

Route::middleware('auth:sanctum')->prefix('admin/supplier-payments')->group(function (): void {
    Route::get('/options', [SupplierPaymentManagementController::class, 'options'])->middleware('permission:supplier_payments.create|supplier_payments.update');
    Route::get('/details', [SupplierPaymentManagementController::class, 'details'])->middleware('permission:supplier_payments.view');
    Route::post('/validate', [SupplierPaymentManagementController::class, 'validatePayment'])->middleware('permission:supplier_payments.validate');
    Route::post('/cancel', [SupplierPaymentManagementController::class, 'cancel'])->middleware('permission:supplier_payments.cancel');
    Route::get('/', [SupplierPaymentManagementController::class, 'index'])->middleware('permission:supplier_payments.view');
    Route::post('/', [SupplierPaymentManagementController::class, 'store'])->middleware('permission:supplier_payments.create');
    Route::put('/', [SupplierPaymentManagementController::class, 'update'])->middleware('permission:supplier_payments.update');
});

Route::middleware('auth:sanctum')->prefix('admin/supplier-returns')->group(function (): void {
    Route::get('/options', [SupplierReturnManagementController::class, 'options'])->middleware('permission:supplier_returns.create|supplier_returns.update');
    Route::get('/details', [SupplierReturnManagementController::class, 'details'])->middleware('permission:supplier_returns.view');
    Route::get('/pdf', [SupplierReturnManagementController::class, 'downloadPdf'])->middleware('permission:supplier_returns.view');
    Route::post('/verify', [SupplierReturnManagementController::class, 'verify'])->middleware('permission:supplier_returns.verify');
    Route::post('/cancel', [SupplierReturnManagementController::class, 'cancel'])->middleware('permission:supplier_returns.cancel');
    Route::get('/', [SupplierReturnManagementController::class, 'index'])->middleware('permission:supplier_returns.view');
    Route::post('/', [SupplierReturnManagementController::class, 'store'])->middleware('permission:supplier_returns.create');
    Route::put('/', [SupplierReturnManagementController::class, 'update'])->middleware('permission:supplier_returns.update');
});

Route::middleware('auth:sanctum')->prefix('admin/supplier-credit-notes')->group(function (): void {
    Route::get('/options', [SupplierCreditNoteManagementController::class, 'options'])->middleware('permission:supplier_credit_notes.create|supplier_credit_notes.update');
    Route::get('/details', [SupplierCreditNoteManagementController::class, 'details'])->middleware('permission:supplier_credit_notes.view');
    Route::post('/validate', [SupplierCreditNoteManagementController::class, 'validateCreditNote'])->middleware('permission:supplier_credit_notes.validate');
    Route::post('/cancel', [SupplierCreditNoteManagementController::class, 'cancel'])->middleware('permission:supplier_credit_notes.cancel');
    Route::get('/', [SupplierCreditNoteManagementController::class, 'index'])->middleware('permission:supplier_credit_notes.view');
    Route::post('/', [SupplierCreditNoteManagementController::class, 'store'])->middleware('permission:supplier_credit_notes.create');
    Route::put('/', [SupplierCreditNoteManagementController::class, 'update'])->middleware('permission:supplier_credit_notes.update');
});

Route::middleware('auth:sanctum')->prefix('admin/users')->group(function (): void {
    Route::get('/', [UserManagementController::class, 'index'])->middleware('permission:users.view');
    Route::post('/', [UserManagementController::class, 'store'])->middleware('permission:users.create');
    Route::put('/', [UserManagementController::class, 'update'])->middleware('permission:users.update');
    Route::delete('/', [UserManagementController::class, 'destroy'])->middleware('permission:users.delete');
    Route::post('/restore', [UserManagementController::class, 'restore'])->middleware('permission:users.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/warehouses')->group(function (): void {
    Route::get('/', [WarehouseManagementController::class, 'index'])->middleware('permission:warehouses.view');
    Route::post('/', [WarehouseManagementController::class, 'store'])->middleware('permission:warehouses.create');
    Route::put('/', [WarehouseManagementController::class, 'update'])->middleware('permission:warehouses.update');
    Route::delete('/', [WarehouseManagementController::class, 'destroy'])->middleware('permission:warehouses.delete');
    Route::post('/restore', [WarehouseManagementController::class, 'restore'])->middleware('permission:warehouses.restore');
    Route::get('/details', [WarehouseManagementController::class, 'show'])->middleware('permission:warehouses.view');
    Route::get('/assignment-options', [WarehouseManagementController::class, 'assignmentOptions'])
        ->middleware('permission:warehouses.assign_users');
    Route::put('/users', [WarehouseManagementController::class, 'assignUsers'])
        ->middleware('permission:warehouses.assign_users');
    Route::delete('/users', [WarehouseManagementController::class, 'removeUser'])
        ->middleware('permission:warehouses.assign_users');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/registers')->group(function (): void {
    Route::get('/', [CashRegisterManagementController::class, 'index'])->middleware('permission:cash_registers.view');
    Route::post('/', [CashRegisterManagementController::class, 'store'])->middleware('permission:cash_registers.create');
    Route::put('/', [CashRegisterManagementController::class, 'update'])->middleware('permission:cash_registers.update');
    Route::delete('/', [CashRegisterManagementController::class, 'destroy'])->middleware('permission:cash_registers.delete');
    Route::post('/restore', [CashRegisterManagementController::class, 'restore'])->middleware('permission:cash_registers.restore');
    Route::get('/assignment-options', [CashRegisterManagementController::class, 'assignmentOptions'])->middleware('permission:cash_registers.assign_users');
    Route::put('/users', [CashRegisterManagementController::class, 'assignUsers'])->middleware('permission:cash_registers.assign_users');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/sessions')->group(function (): void {
    Route::get('/', [CashSessionManagementController::class, 'index'])->middleware('permission:cash_sessions.view');
    Route::get('/open-options', [CashSessionManagementController::class, 'openOptions'])->middleware('permission:cash_sessions.open');
    Route::post('/', [CashSessionManagementController::class, 'store'])->middleware('permission:cash_sessions.open');
    Route::put('/close', [CashSessionManagementController::class, 'close'])->middleware('permission:cash_sessions.close');
    Route::post('/validate', [CashSessionManagementController::class, 'validateSession'])->middleware('permission:cash_sessions.validate');
    Route::post('/cancel', [CashSessionManagementController::class, 'cancel'])->middleware('permission:cash_sessions.cancel');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/counts')->group(function (): void {
    Route::get('/', [CashSessionCountManagementController::class, 'index'])->middleware('permission:cash_session_counts.view');
    Route::post('/', [CashSessionCountManagementController::class, 'store'])->middleware('permission:cash_session_counts.create');
    Route::put('/', [CashSessionCountManagementController::class, 'update'])->middleware('permission:cash_session_counts.create');
    Route::post('/submit', [CashSessionCountManagementController::class, 'submit'])->middleware('permission:cash_session_counts.create');
    Route::post('/verify', [CashSessionCountManagementController::class, 'verify'])->middleware('permission:cash_session_counts.verify');
    Route::post('/reject', [CashSessionCountManagementController::class, 'reject'])->middleware('permission:cash_session_counts.verify');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/denominations')->group(function (): void {
    Route::get('/', [CashDenominationManagementController::class, 'index'])->middleware('permission:cash_denominations.view');
    Route::post('/', [CashDenominationManagementController::class, 'store'])->middleware('permission:cash_denominations.create');
    Route::put('/', [CashDenominationManagementController::class, 'update'])->middleware('permission:cash_denominations.update');
    Route::delete('/', [CashDenominationManagementController::class, 'destroy'])->middleware('permission:cash_denominations.delete');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/movement-types')->group(function (): void {
    Route::get('/', [CashMovementTypeManagementController::class, 'index'])->middleware('permission:cash_movement_types.view');
    Route::post('/', [CashMovementTypeManagementController::class, 'store'])->middleware('permission:cash_movement_types.create');
    Route::put('/', [CashMovementTypeManagementController::class, 'update'])->middleware('permission:cash_movement_types.update');
    Route::delete('/', [CashMovementTypeManagementController::class, 'destroy'])->middleware('permission:cash_movement_types.delete');
});

Route::middleware('auth:sanctum')->prefix('admin/cash/movements')->group(function (): void {
    Route::get('/', [CashMovementManagementController::class, 'index'])->middleware('permission:cash_movements.view');
    Route::get('/options', [CashMovementManagementController::class, 'options'])->middleware('permission:cash_movements.create');
    Route::get('/attachment', [CashMovementManagementController::class, 'attachment'])->middleware('permission:cash_movements.view');
    Route::post('/', [CashMovementManagementController::class, 'store'])->middleware('permission:cash_movements.create');
    Route::post('/reverse', [CashMovementManagementController::class, 'reverse'])->middleware('permission:cash_movements.reverse');
});

Route::middleware('auth:sanctum')->prefix('admin/categories')->group(function (): void {
    Route::get('/', [CategoryManagementController::class, 'index'])->middleware('permission:categories.view|cash_sessions.view');
    Route::get('/details', [CategoryManagementController::class, 'details'])->middleware('permission:categories.view');
    Route::post('/', [CategoryManagementController::class, 'store'])->middleware('permission:categories.create');
    Route::get('/products', [CategoryManagementController::class, 'products']);
    Route::post('/products', [CategoryManagementController::class, 'storeProduct']);
    Route::get('/products/manage', [CategoryManagementController::class, 'manageProduct']);
    Route::get('/products/movements', [CategoryManagementController::class, 'stockMovements']);
    Route::get('/products/inventories', [CategoryManagementController::class, 'stockInventories']);
    Route::get('/products/adjustments/full', [CategoryManagementController::class, 'fullStockAdjustments']);
    Route::get('/products/adjustments/full/details', [CategoryManagementController::class, 'showFullStockAdjustment']);
    Route::get('/products/adjustments/full/products', [CategoryManagementController::class, 'fullStockAdjustmentProducts']);
    Route::post('/products/adjustments/full', [CategoryManagementController::class, 'saveFullStockAdjustment']);
    Route::put('/products/adjustments/full', [CategoryManagementController::class, 'saveFullStockAdjustment']);
    Route::get('/products/inventories/details', [CategoryManagementController::class, 'showStockInventory']);
    Route::get('/products/inventories/full', [CategoryManagementController::class, 'showFullStockInventory']);
    Route::post('/products/inventories/full', [CategoryManagementController::class, 'storeFullStockInventory']);
    Route::put('/products/inventories/full', [CategoryManagementController::class, 'updateFullStockInventory']);
    Route::get('/products/stocks', [CategoryManagementController::class, 'productStocksByWarehouse']);
    Route::get('/products/alerts', [StockAlertManagementController::class, 'index']);
    Route::get('/products/reports', [StockReportManagementController::class, 'index']);
    Route::put('/products', [CategoryManagementController::class, 'updateProduct']);
    Route::post('/products/prices', [CategoryManagementController::class, 'updateProductPrices']);
    Route::put('/products/prices', [CategoryManagementController::class, 'updateProductPrices']);
    Route::post('/products/stocks', [CategoryManagementController::class, 'saveProductStock']);
    Route::put('/products/stocks', [CategoryManagementController::class, 'saveProductStock']);
    Route::post('/products/inventories', [CategoryManagementController::class, 'storeProductStockInventory']);
    Route::put('/products/inventories', [CategoryManagementController::class, 'updateProductStockInventory']);
    Route::post('/products/adjustments', [CategoryManagementController::class, 'saveProductStockAdjustment']);
    Route::put('/products/adjustments', [CategoryManagementController::class, 'saveProductStockAdjustment']);
    Route::post('/products/units', [CategoryManagementController::class, 'saveProductUnit']);
    Route::put('/products/units', [CategoryManagementController::class, 'saveProductUnit']);
    Route::delete('/products/units', [CategoryManagementController::class, 'destroyProductUnit']);
    Route::post('/products/images', [CategoryManagementController::class, 'saveProductImage']);
    Route::put('/products/images', [CategoryManagementController::class, 'saveProductImage']);
    Route::delete('/products/images', [CategoryManagementController::class, 'destroyProductImage']);
    Route::post('/products/barcodes', [CategoryManagementController::class, 'saveProductBarcode']);
    Route::put('/products/barcodes', [CategoryManagementController::class, 'saveProductBarcode']);
    Route::delete('/products/barcodes', [CategoryManagementController::class, 'updateProductBarcodeArchive']);
    Route::post('/products/barcodes/restore', [CategoryManagementController::class, 'updateProductBarcodeArchive']);
    Route::post('/products/packagings', [CategoryManagementController::class, 'saveProductPackaging']);
    Route::put('/products/packagings', [CategoryManagementController::class, 'saveProductPackaging']);
    Route::delete('/products/packagings', [CategoryManagementController::class, 'destroyProductPackaging']);
    Route::delete('/products', [CategoryManagementController::class, 'destroyProduct']);
    Route::put('/', [CategoryManagementController::class, 'update'])->middleware('permission:categories.update');
    Route::delete('/', [CategoryManagementController::class, 'destroy'])->middleware('permission:categories.delete');
    Route::post('/restore', [CategoryManagementController::class, 'restore'])->middleware('permission:categories.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/customer-types')->group(function (): void {
    Route::get('/', [CustomerTypeManagementController::class, 'index'])->middleware('permission:customer_types.view');
    Route::post('/', [CustomerTypeManagementController::class, 'store'])->middleware('permission:customer_types.create');
    Route::put('/', [CustomerTypeManagementController::class, 'update'])->middleware('permission:customer_types.update');
    Route::delete('/', [CustomerTypeManagementController::class, 'destroy'])->middleware('permission:customer_types.delete');
    Route::post('/restore', [CustomerTypeManagementController::class, 'restore'])->middleware('permission:customer_types.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/customer-groups')->group(function (): void {
    Route::get('/', [CustomerGroupManagementController::class, 'index'])->middleware('permission:customer_groups.view');
    Route::post('/', [CustomerGroupManagementController::class, 'store'])->middleware('permission:customer_groups.create');
    Route::put('/', [CustomerGroupManagementController::class, 'update'])->middleware('permission:customer_groups.update');
    Route::delete('/', [CustomerGroupManagementController::class, 'destroy'])->middleware('permission:customer_groups.delete');
    Route::post('/restore', [CustomerGroupManagementController::class, 'restore'])->middleware('permission:customer_groups.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/customers')->group(function (): void {
    Route::post('/accounts', [CustomerAccountManagementController::class, 'store'])->middleware('permission:customers.update');
    Route::put('/accounts', [CustomerAccountManagementController::class, 'update'])->middleware('permission:customers.update');
    Route::post('/accounts/movements', [CustomerAccountManagementController::class, 'storeMovement'])->middleware('permission:customers.update');
    Route::get('/documents/download', [CustomerDocumentManagementController::class, 'download'])->middleware('permission:customers.view');
    Route::post('/documents', [CustomerDocumentManagementController::class, 'store'])->middleware('permission:customers.update');
    Route::put('/documents', [CustomerDocumentManagementController::class, 'update'])->middleware('permission:customers.update');
    Route::delete('/documents', [CustomerDocumentManagementController::class, 'destroy'])->middleware('permission:customers.delete');
    Route::get('/details', [CustomerManagementController::class, 'details'])->middleware('permission:customers.view');
    Route::post('/contacts', [CustomerManagementController::class, 'storeContact'])->middleware('permission:customers.update');
    Route::put('/contacts', [CustomerManagementController::class, 'updateContact'])->middleware('permission:customers.update');
    Route::delete('/contacts', [CustomerManagementController::class, 'destroyContact'])->middleware('permission:customers.delete');
    Route::post('/addresses', [CustomerManagementController::class, 'storeAddress'])->middleware('permission:customers.update');
    Route::put('/addresses', [CustomerManagementController::class, 'updateAddress'])->middleware('permission:customers.update');
    Route::delete('/addresses', [CustomerManagementController::class, 'destroyAddress'])->middleware('permission:customers.delete');
    Route::get('/', [CustomerManagementController::class, 'index'])->middleware('permission:customers.view|cash_sessions.view');
    Route::post('/', [CustomerManagementController::class, 'store'])->middleware('permission:customers.create|cash_sessions.view');
    Route::put('/', [CustomerManagementController::class, 'update'])->middleware('permission:customers.update');
    Route::delete('/', [CustomerManagementController::class, 'destroy'])->middleware('permission:customers.delete');
    Route::post('/restore', [CustomerManagementController::class, 'restore'])->middleware('permission:customers.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/brands')->group(function (): void {
    Route::get('/', [BrandManagementController::class, 'index'])->middleware('permission:brands.view');
    Route::post('/', [BrandManagementController::class, 'store'])->middleware('permission:brands.create');
    Route::put('/', [BrandManagementController::class, 'update'])->middleware('permission:brands.update');
    Route::delete('/', [BrandManagementController::class, 'destroy'])->middleware('permission:brands.delete');
    Route::post('/restore', [BrandManagementController::class, 'restore'])->middleware('permission:brands.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/units')->group(function (): void {
    Route::get('/', [UnitManagementController::class, 'index'])->middleware('permission:units.view');
    Route::post('/', [UnitManagementController::class, 'store'])->middleware('permission:units.create');
    Route::put('/', [UnitManagementController::class, 'update'])->middleware('permission:units.update');
    Route::delete('/', [UnitManagementController::class, 'destroy'])->middleware('permission:units.delete');
    Route::post('/restore', [UnitManagementController::class, 'restore'])->middleware('permission:units.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-types')->group(function (): void {
    Route::get('/', [PackagingTypeManagementController::class, 'index'])->middleware('permission:packaging_types.view');
    Route::post('/', [PackagingTypeManagementController::class, 'store'])->middleware('permission:packaging_types.create');
    Route::put('/', [PackagingTypeManagementController::class, 'update'])->middleware('permission:packaging_types.update');
    Route::delete('/', [PackagingTypeManagementController::class, 'destroy'])->middleware('permission:packaging_types.delete');
    Route::post('/restore', [PackagingTypeManagementController::class, 'restore'])->middleware('permission:packaging_types.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/packagings')->group(function (): void {
    Route::get('/', [PackagingManagementController::class, 'index'])->middleware('permission:packagings.view');
    Route::post('/', [PackagingManagementController::class, 'store'])->middleware('permission:packagings.create');
    Route::put('/', [PackagingManagementController::class, 'update'])->middleware('permission:packagings.update');
    Route::delete('/', [PackagingManagementController::class, 'destroy'])->middleware('permission:packagings.delete');
    Route::post('/restore', [PackagingManagementController::class, 'restore'])->middleware('permission:packagings.restore');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-stocks')->group(function (): void {
    Route::get('/', [PackagingStockManagementController::class, 'index'])->middleware('permission:packaging.stocks.view');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-movements')->group(function (): void {
    Route::get('/', [PackagingMovementManagementController::class, 'index'])->middleware('permission:packaging.movements.view');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-inventories')->group(function (): void {
    Route::get('/', [PackagingInventoryManagementController::class, 'index'])->middleware('permission:packaging.inventories.view');
    Route::post('/', [PackagingInventoryManagementController::class, 'store'])->middleware('permission:packaging.inventories.create');
    Route::get('/{encryptedId}', [PackagingInventoryManagementController::class, 'show'])->middleware('permission:packaging.inventories.view');
    Route::post('/{encryptedId}/start', [PackagingInventoryManagementController::class, 'start'])->middleware('permission:packaging.inventories.update');
    Route::put('/{encryptedId}/counts', [PackagingInventoryManagementController::class, 'count'])->middleware('permission:packaging.inventories.count');
    Route::post('/{encryptedId}/submit', [PackagingInventoryManagementController::class, 'submit'])->middleware('permission:packaging.inventories.update');
    Route::post('/{encryptedId}/validate', [PackagingInventoryManagementController::class, 'validateInventory'])->middleware('permission:packaging.inventories.validate');
    Route::post('/{encryptedId}/cancel', [PackagingInventoryManagementController::class, 'cancel'])->middleware('permission:packaging.inventories.cancel');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-deposit-ledgers')->group(function (): void {
    Route::get('/', [PackagingDepositLedgerManagementController::class, 'index'])
        ->middleware('permission:packaging.deposits.view');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-alerts')->group(function (): void {
    Route::get('/', [PackagingAlertManagementController::class, 'index'])
        ->middleware('permission:packaging.alerts.view');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-dashboard')->group(function (): void {
    Route::get('/', [PackagingDashboardManagementController::class, 'index'])
        ->middleware('permission:packaging.dashboard.view');
});

Route::middleware('auth:sanctum')->prefix('admin/packaging-reports')->group(function (): void {
    Route::get('/', [PackagingReportManagementController::class, 'index'])
        ->middleware('permission:packaging.reports.view');
    Route::get('/export', [PackagingReportManagementController::class, 'export'])
        ->middleware('permission:packaging.reports.export');
});

Route::middleware(['auth:sanctum', 'permission:audit_logs.view'])->prefix('admin/audit-logs')->group(function (): void {
    Route::get('/', [AuditLogController::class, 'index']);
});

Route::middleware('auth:sanctum')->prefix('admin/supplier-reports')->group(function (): void {
    Route::get('/', [SupplierReportManagementController::class, 'index'])
        ->middleware('permission:reports.view');
    Route::get('/export', [SupplierReportManagementController::class, 'export'])
        ->middleware('permission:reports.export');
});
