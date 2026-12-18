<?php

namespace App\Interfaces;

use App\Enums\StockInventoryType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductPackaging;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

interface CategoryManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCategories(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string} $filters */
    public function paginateCatalogueProducts(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string, warehouse_code?: ?string, category_code?: ?string} $filters */
    public function paginateProductStockCatalogue(array $filters, int $perPage): LengthAwarePaginator;

    /** @return array{warehouses: list<array{code: string, name: string}>, categories: list<array{code: string, name: string}>} */
    public function productStockFilterOptions(): array;

    /** @return array{total: int, active: int, inactive: int, categories: int} */
    public function productCatalogueSummary(): array;

    public function categoriesForParentSelect(): Collection;

    public function categoryById(int $id, bool $withTrashed = false): ?Category;

    public function categoryDetailsById(int $id, bool $withTrashed = false): ?Category;

    /** @return Collection<int, Unit> */
    public function activeProductUnits(): Collection;

    public function activeProductUnitById(int $id): ?Unit;

    /** @return Collection<int, Brand> */
    public function activeProductBrands(): Collection;

    public function activeProductBrandExists(int $id): bool;

    public function productCodeExists(string $code, ?int $ignoreId = null): bool;

    public function productCurrency(): string;

    public function managedProductById(int $id): Product;

    public function productUnits(Product $product, int $page): Paginator;

    /**
     * @template TResult
     *
     * @param  Closure(Product): TResult  $operation
     * @return TResult
     */
    public function withLockedProduct(int $id, Closure $operation): mixed;

    public function productImages(Product $product, int $page): Paginator;

    /** @return Collection<int, ProductUnit> */
    public function productAssignmentUnitOptions(Product $product): Collection;

    public function productBarcodes(Product $product, int $page, bool $archived): Paginator;

    public function productPackagings(Product $product, int $page): Paginator;

    /** @return Collection<int, Packaging> */
    public function availableProductPackagingOptions(Product $product): Collection;

    public function activePackagingExists(int $id): bool;

    public function productPackagingById(Product $product, int $id): ProductPackaging;

    /** @param array<string, mixed> $attributes */
    public function saveProductPackaging(Product $product, ?ProductPackaging $association, array $attributes): ProductPackaging;

    public function clearOtherPrimaryProductPackagings(Product $product, ProductPackaging $primary): void;

    public function deleteProductPackaging(ProductPackaging $association): void;

    public function productBarcodeById(Product $product, int $id, bool $archived = false): ProductBarcode;

    /** @param array<string, mixed> $attributes */
    public function saveProductBarcode(Product $product, ?ProductBarcode $barcode, array $attributes): ProductBarcode;

    public function clearOtherPrimaryProductBarcodes(Product $product, ProductBarcode $primary): void;

    public function hasActivePrimaryProductBarcode(Product $product, ?int $productUnitId): bool;

    public function archiveProductBarcode(ProductBarcode $barcode): void;

    public function restoreProductBarcode(ProductBarcode $barcode, bool $isPrimary): void;

    public function productImageById(Product $product, int $id): ProductImage;

    /** @param array<string, mixed> $attributes */
    public function saveProductImage(Product $product, ?ProductImage $image, array $attributes): ProductImage;

    public function clearOtherPrimaryProductImages(Product $product, ProductImage $primary): void;

    public function deleteProductImage(ProductImage $image): void;

    public function publicProductImagePathInUse(string $path): bool;

    public function productUnitById(Product $product, int $id): ProductUnit;

    public function ensureBaseProductUnit(Product $product): ProductUnit;

    /** @param array<string, mixed> $attributes */
    public function saveProductUnit(Product $product, ?ProductUnit $productUnit, array $attributes): ProductUnit;

    public function clearOtherDefaultProductUnits(Product $product, ProductUnit $default): void;

    public function deleteProductUnit(ProductUnit $productUnit): void;

    public function productStocks(int $productId, int $page): Paginator;

    /** @return Collection<int, Warehouse> */
    public function productStockWarehouseOptions(Product $product): Collection;

    public function productStockById(Product $product, int $stockId): Stock;

    public function productStockForWarehouse(Product $product, int $warehouseId): Stock;

    public function stockWarehouseIsActive(int $warehouseId): bool;

    /** @param array{type: string, quantity_delta: string, quantity_before: string, quantity_after: string, reason: string, notes: ?string, document_reference?: string, unit_cost?: string, created_by: int, occurred_at: CarbonInterface}|null $movement */
    public function saveProductStock(Stock $stock, ?array $movement): void;

    public function productStockInventories(Product $product, int $page): Paginator;

    /** @param array{search?: ?string, warehouse_code?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string} $filters */
    public function paginateStockInventories(array $filters, int $perPage): LengthAwarePaginator;

    public function productStockInventoryItem(Product $product, int $inventoryId): StockInventoryItem;

    /**
     * @param  array<string, mixed>  $inventoryAttributes
     * @param  array<string, mixed>  $itemAttributes
     */
    public function createProductStockInventory(array $inventoryAttributes, array $itemAttributes): StockInventoryItem;

    public function saveProductStockInventory(StockInventoryItem $item): void;

    /** @param Closure(Collection<int, Product>): StockInventory $operation */
    public function withLockedTrackedProducts(Closure $operation): StockInventory;

    /** @param Closure(Collection<int, Product>): StockAdjustment $operation */
    public function withLockedTrackedProductsForAdjustment(Closure $operation): StockAdjustment;

    /** @param Closure(StockInventory): StockInventory $operation */
    public function withLockedFullStockInventory(int $inventoryId, Closure $operation): StockInventory;

    public function stockInventory(int $inventoryId, ?StockInventoryType $type = null): StockInventory;

    /**
     * @param  list<int>  $productIds
     * @return Collection<int, Stock>
     */
    public function inventoryStocks(int $warehouseId, array $productIds): Collection;

    /**
     * @param  array<string, mixed>  $inventoryAttributes
     * @param  list<array<string, mixed>>  $items
     */
    public function createFullStockInventory(array $inventoryAttributes, array $items): StockInventory;

    public function saveFullStockInventory(StockInventory $inventory): void;

    public function productStockAdjustments(Product $product, int $page): Paginator;

    /** @return Collection<int, Warehouse> */
    public function productAdjustmentWarehouses(Product $product): Collection;

    public function productStockAdjustmentItem(Product $product, int $adjustmentId): StockAdjustmentItem;

    /**
     * @param  array<string, mixed>  $adjustmentAttributes
     * @param  array<string, mixed>  $itemAttributes
     */
    public function createProductStockAdjustment(array $adjustmentAttributes, array $itemAttributes): StockAdjustmentItem;

    public function saveProductStockAdjustment(StockAdjustmentItem $item): void;

    /** @param Closure(StockAdjustment): StockAdjustment $operation */
    public function withLockedFullStockAdjustment(int $adjustmentId, Closure $operation): StockAdjustment;

    public function fullStockAdjustment(int $adjustmentId): StockAdjustment;

    /** @param array<string, mixed> $attributes @param list<array<string, mixed>> $items */
    public function createFullStockAdjustment(array $attributes, array $items): StockAdjustment;

    public function saveFullStockAdjustment(StockAdjustment $adjustment): void;

    /** @return Collection<int, Warehouse> */
    public function fullStockAdjustmentWarehouses(): Collection;

    /** @return Collection<int, Product> */
    public function trackedProductsForWarehouse(int $warehouseId): Collection;

    /** @param array<string, mixed> $filters */
    public function paginateFullStockAdjustments(array $filters, int $perPage): LengthAwarePaginator;

    public function productMovements(int $productId, int $page, ?int $stockId = null, ?int $perPage = null, ?string $search = null): Paginator;

    /** @param array{search?: ?string, warehouse_code?: ?string, user_id?: ?int, type?: ?string, date_from?: ?string, date_to?: ?string} $filters */
    public function paginateStockMovements(array $filters, int $perPage): LengthAwarePaginator;

    /** @return list<array{code: string, name: string}> */
    public function stockWarehouseFilterOptions(): array;

    /** @return Collection<int, User> */
    public function stockMovementFilterUsers(): Collection;

    /** @param array{warehouse_code?: string|null, status?: string|null, date_from?: string|null, date_to?: string|null} $filters */
    public function productPrices(Product $product, int $page, array $filters = []): Paginator;

    /** @param array{date_from?: string|null, date_to?: string|null, search?: string|null, unit_code?: string|null, user_id?: int|null} $filters */
    public function productPriceHistory(Product $product, int $page, int $perPage, array $filters): LengthAwarePaginator;

    /** @return Collection<int, ProductUnit> */
    public function productPriceHistoryFilterUnits(Product $product): Collection;

    /** @return Collection<int, User> */
    public function productPriceHistoryFilterUsers(Product $product): Collection;

    /** @return Collection<int, Warehouse> */
    public function activeProductWarehouses(): Collection;

    /** @return Collection<int, Warehouse> */
    public function productPriceFilterWarehouseOptions(Product $product): Collection;

    public function availablePriceWarehouse(?int $warehouseId): ?Warehouse;

    public function productPriceById(Product $product, int $id): ProductPrice;

    public function productPriceForWarehouse(ProductUnit $unit, int $warehouseId): ProductPrice;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{purchase_price: string|int|float|null, reference_price: string|int|float|null}  $prices
     */
    public function createProduct(array $attributes, array $prices, ?int $warehouseId): void;

    /** @param array<string, mixed> $attributes */
    public function updateProduct(int $id, array $attributes): ?string;

    /** @param array{purchase_price: string|int|float|null, reference_price: string|int|float|null} $prices */
    public function saveProductPrice(ProductPrice $price, array $prices, int $actorId, ?string $reason = null, ?bool $isActive = null): void;

    public function deleteProduct(int $id): void;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    public function hasChildren(Category $category): bool;

    /** @param array<string, mixed> $attributes */
    public function createCategory(array $attributes): Category;

    /** @param array<string, mixed> $attributes */
    public function updateCategory(Category $category, array $attributes): Category;

    public function deleteCategory(Category $category): void;

    public function restoreCategory(Category $category): Category;
}
