<?php

namespace App\Repositories;

use App\Enums\ProductPriceType;
use App\Enums\StockInventoryType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductPackaging;
use App\Models\ProductPrice;
use App\Models\ProductPriceHistory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryManagementRepository implements CategoryManagementInterface
{
    public function paginateCategories(array $filters, int $perPage): LengthAwarePaginator
    {
        return Category::query()
            ->with(['parent:id,name,code', 'children' => function (HasMany $query): void {
                $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
            }])
            ->withCount('children')
            ->whereNull('parent_id')
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['parent_id'] ?? null, fn (Builder $query, int $parentId) => $query->where('parent_id', $parentId))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'sort_order', $filters['sort_direction'] ?? 'asc')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function paginateCatalogueProducts(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->catalogueProductsQuery($filters)->paginate($perPage);
    }

    public function paginateProductStockCatalogue(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->catalogueProductsQuery($filters)
            ->leftJoin('stocks', 'stocks.product_id', '=', 'products.id')
            ->leftJoin('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')
            ->addSelect('products.base_unit_id', 'stocks.quantity as stock_quantity', 'warehouses.code as stock_warehouse_code', 'warehouses.name as stock_warehouse_name')
            ->with('baseUnit:id,name,symbol')
            ->withCasts(['stock_quantity' => 'decimal:6'])
            ->when(isset($filters['warehouse_code']), fn (Builder $query): Builder => $query->where('warehouses.code', $filters['warehouse_code']))
            ->when(isset($filters['category_code']), fn (Builder $query): Builder => $query->whereHas('category', fn (Builder $category): Builder => $category->where('code', $filters['category_code'])))
            ->orderBy('warehouses.name')
            ->orderBy('stocks.id')
            ->paginate($perPage);
    }

    /** @param array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string} $filters */
    private function catalogueProductsQuery(array $filters): Builder
    {
        return Product::query()
            ->select('products.id', 'products.category_id', 'products.base_unit_id', 'products.code', 'products.name', 'products.image', 'products.is_active', 'products.created_at')
            ->with(['category:id,name,parent_id,code', 'category.parent:id,name,parent_id,code', 'primaryImage:id,product_id,path,disk,alt_text', 'baseUnit:id,name,symbol', 'baseProductUnit:id,product_id', 'baseProductUnit.price', 'productUnits.unit:id,name,symbol', 'productUnits.price', 'productUnits.previewImage:id,product_id,product_unit_id,path,disk,alt_text,is_primary,sort_order', 'productPackagings.packaging'])
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('products.is_active', $filters['status'] === 'active'))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('products.created_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('products.created_at', '<=', $filters['date_to']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.$filters['search'].'%';

                $query->where(fn (Builder $query): Builder => $query
                    ->whereLike('products.code', $pattern)
                    ->orWhereLike('products.name', $pattern)
                    ->orWhereHas('category', fn (Builder $category): Builder => $category
                        ->whereLike('name', $pattern)
                        ->orWhereLike('code', $pattern)
                        ->orWhereHas('parent', fn (Builder $parent): Builder => $parent->whereLike('name', $pattern)->orWhereLike('code', $pattern))));
            })
            ->orderBy('products.name')
            ->orderBy('products.id');
    }

    public function productStockFilterOptions(): array
    {
        return [
            'warehouses' => $this->stockWarehouseFilterOptions(),
            'categories' => Category::withTrashed()->orderBy('name')->orderBy('code')->get(['code', 'name'])
                ->map(fn (Category $category): array => $category->only(['code', 'name']))->all(),
        ];
    }

    public function productCatalogueSummary(): array
    {
        $counts = Product::query()->toBase()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_active THEN 1 ELSE 0 END) as active')
            ->first();
        $total = (int) $counts->total;
        $active = (int) $counts->active;

        return ['total' => $total, 'active' => $active, 'inactive' => $total - $active, 'categories' => Category::query()->count()];
    }

    public function categoriesForParentSelect(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'parent_id', 'code', 'name']);
    }

    public function categoryById(int $id, bool $withTrashed = false): ?Category
    {
        $query = Category::query()->with('parent:id,name');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function categoryDetailsById(int $id, bool $withTrashed = false): ?Category
    {
        $products = fn (HasMany $relation): HasMany => $relation
            ->select('id', 'category_id', 'base_unit_id', 'brand_id', 'code', 'name', 'slug', 'description', 'reference', 'image', 'track_stock', 'is_active')
            ->with(['baseUnit:id,name', 'brand:id,code,name', 'baseProductUnit.price', 'primaryImage:id,product_id,path,disk'])
            ->orderBy('name')
            ->orderBy('id');

        $query = Category::query()
            ->with(['parent:id,name', 'products' => $products])
            ->withCount('children');

        if ($withTrashed) {
            $query->withTrashed();
        }

        $category = $query->find($id);
        if ($category === null) {
            return null;
        }

        $parents = collect([$category]);
        while ($parents->isNotEmpty()) {
            $childrenByParent = Category::query()
                ->with(['products' => $products])
                ->whereIn('parent_id', $parents->map(fn (Category $parent): int => $parent->id)->all())
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy('parent_id');
            $nextParents = collect();

            foreach ($parents as $parent) {
                $children = $childrenByParent->get($parent->id, collect());
                $parent->setRelation('children', $children);
                $parent->setAttribute('children_count', $children->count());

                foreach ($children as $child) {
                    $child->setRelation('parent', $parent);
                }

                $nextParents = $nextParents->concat($children);
            }

            $parents = $nextParents;
        }

        return $category;
    }

    public function activeProductUnits(): Collection
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'symbol']);
    }

    public function activeProductUnitById(int $id): ?Unit
    {
        return Unit::query()->where('is_active', true)->find($id);
    }

    public function activeProductBrands(): Collection
    {
        return Brand::query()->where('is_active', true)->orderBy('name')->orderBy('id')->get(['id', 'code', 'name']);
    }

    public function activeProductBrandExists(int $id): bool
    {
        return Brand::query()->whereKey($id)->where('is_active', true)->exists();
    }

    public function productCodeExists(string $code, ?int $ignoreId = null): bool
    {
        return Product::withTrashed()->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function productCurrency(): string
    {
        return CompanySetting::query()->value('currency') ?: 'MGA';
    }

    public function managedProductById(int $id): Product
    {
        return Product::query()
            ->with([
                'category:id,name', 'baseUnit:id,name', 'brand:id,code,name', 'baseProductUnit.price', 'primaryImage:id,product_id,path,disk',
                'baseProductUnit.preferredBarcode' => fn (HasOne $barcode): HasOne => $barcode
                    ->where('product_id', $id)
                    ->select('id', 'product_unit_id', 'barcode', 'type'),
            ])
            ->withSum(['stocks as available_stock' => fn (Builder $stocks): Builder => $stocks
                ->whereHas('warehouse', fn (Builder $warehouse): Builder => $warehouse->withoutTrashed()->where('is_active', true))], 'quantity')
            ->withCasts(['available_stock' => 'decimal:6'])
            ->findOrFail($id);
    }

    public function productUnits(Product $product, int $page): Paginator
    {
        return $product->productUnits()
            ->with([
                'unit:id,code,name,symbol',
                'previewImage' => fn (HasOne $image): HasOne => $this->selectUnitPreviewImage($image, $product),
            ])
            ->orderByDesc('is_base')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function withLockedProduct(int $id, Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(Product::query()->lockForUpdate()->findOrFail($id)));
    }

    public function productImages(Product $product, int $page): Paginator
    {
        return $product->images()
            ->with('productUnit:id,code,name')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productAssignmentUnitOptions(Product $product): Collection
    {
        return $product->productUnits()->orderBy('name')->orderBy('id')->get(['id', 'code', 'name', 'is_base', 'is_active']);
    }

    public function productBarcodes(Product $product, int $page, bool $archived): Paginator
    {
        $barcodes = $product->barcodes();
        if ($archived) {
            $barcodes->onlyTrashed();
        }

        return $barcodes
            ->with([
                'productUnit:id,code,name',
                'productUnit.previewImage' => fn (HasOne $image): HasOne => $this->selectUnitPreviewImage($image, $product),
            ])
            ->orderByDesc('is_primary')
            ->orderBy('barcode')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    private function selectUnitPreviewImage(HasOne $image, Product $product): HasOne
    {
        return $image->where('product_id', $product->id)
            ->select('id', 'product_unit_id', 'disk', 'path', 'alt_text');
    }

    public function productPackagings(Product $product, int $page): Paginator
    {
        return $product->productPackagings()
            ->with([
                'packaging:id,packaging_type_id,code,name,image,is_deposit_required,deposit_amount,is_reusable,is_active,deleted_at',
                'packaging.packagingType' => fn (BelongsTo $type): BelongsTo => $type->withTrashed()->select('id', 'name'),
            ])
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function availableProductPackagingOptions(Product $product): Collection
    {
        return Packaging::query()
            ->where('is_active', true)
            ->whereNotIn('id', $product->productPackagings()->select('packaging_id')->getQuery())
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'code', 'name']);
    }

    public function activePackagingExists(int $id): bool
    {
        return Packaging::query()->whereKey($id)->where('is_active', true)->exists();
    }

    public function productPackagingById(Product $product, int $id): ProductPackaging
    {
        return $product->productPackagings()->findOrFail($id);
    }

    public function saveProductPackaging(Product $product, ?ProductPackaging $association, array $attributes): ProductPackaging
    {
        $association ??= $product->productPackagings()->make();
        $association->fill($attributes)->save();

        return $association;
    }

    public function clearOtherPrimaryProductPackagings(Product $product, ProductPackaging $primary): void
    {
        $product->productPackagings()
            ->where('is_primary', true)
            ->whereKeyNot($primary->id)
            ->get()
            ->each(fn (ProductPackaging $association) => $association->update(['is_primary' => false]));
    }

    public function deleteProductPackaging(ProductPackaging $association): void
    {
        $association->delete();
    }

    public function productBarcodeById(Product $product, int $id, bool $archived = false): ProductBarcode
    {
        $barcodes = $product->barcodes();
        if ($archived) {
            $barcodes->onlyTrashed();
        }

        return $barcodes->findOrFail($id);
    }

    public function saveProductBarcode(Product $product, ?ProductBarcode $barcode, array $attributes): ProductBarcode
    {
        $barcode ??= $product->barcodes()->make();
        $barcode->fill($attributes)->save();

        return $barcode;
    }

    public function clearOtherPrimaryProductBarcodes(Product $product, ProductBarcode $primary): void
    {
        $this->primaryProductBarcodes($product, $primary->product_unit_id)
            ->whereKeyNot($primary->id)
            ->get()
            ->each(fn (ProductBarcode $barcode) => $barcode->update(['is_primary' => false]));
    }

    public function hasActivePrimaryProductBarcode(Product $product, ?int $productUnitId): bool
    {
        return $this->primaryProductBarcodes($product, $productUnitId)->where('is_active', true)->exists();
    }

    public function archiveProductBarcode(ProductBarcode $barcode): void
    {
        $barcode->delete();
    }

    public function restoreProductBarcode(ProductBarcode $barcode, bool $isPrimary): void
    {
        $barcode->is_primary = $isPrimary;
        $barcode->restore();
    }

    private function primaryProductBarcodes(Product $product, ?int $productUnitId): HasMany
    {
        return $product->barcodes()->where('product_unit_id', $productUnitId)->where('is_primary', true);
    }

    public function productImageById(Product $product, int $id): ProductImage
    {
        return $product->images()->findOrFail($id);
    }

    public function saveProductImage(Product $product, ?ProductImage $image, array $attributes): ProductImage
    {
        $image ??= $product->images()->make();
        $image->fill($attributes)->save();

        return $image;
    }

    public function clearOtherPrimaryProductImages(Product $product, ProductImage $primary): void
    {
        $product->images()
            ->where('product_unit_id', $primary->product_unit_id)
            ->where('is_primary', true)
            ->whereKeyNot($primary->id)
            ->get()
            ->each(fn (ProductImage $image) => $image->update(['is_primary' => false]));
    }

    public function deleteProductImage(ProductImage $image): void
    {
        $image->delete();
    }

    public function publicProductImagePathInUse(string $path): bool
    {
        return ProductImage::query()->where('disk', 'public')->where('path', $path)->exists()
            || Product::withTrashed()->where('image', $path)->exists();
    }

    public function productUnitById(Product $product, int $id): ProductUnit
    {
        return $product->productUnits()->findOrFail($id);
    }

    public function saveProductUnit(Product $product, ?ProductUnit $productUnit, array $attributes): ProductUnit
    {
        $productUnit ??= $product->productUnits()->make();
        $productUnit->fill($attributes)->save();

        return $productUnit;
    }

    public function clearOtherDefaultProductUnits(Product $product, ProductUnit $default): void
    {
        $product->productUnits()
            ->where('is_default', true)
            ->whereKeyNot($default->id)
            ->get()
            ->each(fn (ProductUnit $productUnit) => $productUnit->update(['is_default' => false]));
    }

    public function deleteProductUnit(ProductUnit $productUnit): void
    {
        $productUnit->delete();
    }

    public function productStocks(int $productId, int $page): Paginator
    {
        return Stock::query()
            ->where('product_id', $productId)
            ->with('warehouse:id,code,name,is_active,deleted_at')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productStockWarehouseOptions(Product $product): Collection
    {
        return Warehouse::query()->where('is_active', true)
            ->whereNotIn('id', Stock::query()->where('product_id', $product->id)->select('warehouse_id'))
            ->orderByDesc('is_main')->orderBy('name')->orderBy('id')
            ->get(['id', 'code', 'name']);
    }

    public function productStockById(Product $product, int $stockId): Stock
    {
        return Stock::query()->where('product_id', $product->id)->lockForUpdate()->findOrFail($stockId);
    }

    public function productStockForWarehouse(Product $product, int $warehouseId): Stock
    {
        return Stock::query()->lockForUpdate()->firstOrNew(['product_id' => $product->id, 'warehouse_id' => $warehouseId]);
    }

    public function stockWarehouseIsActive(int $warehouseId): bool
    {
        return Warehouse::query()->where('is_active', true)->sharedLock()->find($warehouseId, ['id']) !== null;
    }

    public function saveProductStock(Stock $stock, ?array $movement): void
    {
        $stock->save();

        if ($movement !== null) {
            $stock->movements()->create(['reference' => 'STK-'.Str::ulid(), ...$movement]);
        }
    }

    public function productStockInventories(Product $product, int $page): Paginator
    {
        return $this->stockInventoryItemsQuery()->where('product_id', $product->id)
            ->latest('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function paginateStockInventories(array $filters, int $perPage): LengthAwarePaginator
    {
        return StockInventory::query()
            ->with('warehouse:id,code,name,is_active,deleted_at')
            ->when(isset($filters['warehouse_code']), fn (Builder $query): Builder => $query->whereIn(
                'warehouse_id',
                Warehouse::withTrashed()->select('id')->where('code', $filters['warehouse_code']),
            ))
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('inventory_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('inventory_date', '<=', $filters['date_to']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.$filters['search'].'%';

                $query->where(fn (Builder $query): Builder => $query
                    ->whereLike('reference', $pattern)
                    ->orWhereLike('name', $pattern)
                    ->orWhereHas('items.product', fn (Builder $product): Builder => $product
                        ->whereLike('name', $pattern)
                        ->orWhereLike('code', $pattern)));
            })
            ->latest('inventory_date')
            ->latest('id')
            ->paginate($perPage);
    }

    /** @return Builder<StockInventoryItem> */
    private function stockInventoryItemsQuery(): Builder
    {
        return StockInventoryItem::query()
            ->with(['inventory' => fn (BelongsTo $inventory): BelongsTo => $inventory
                ->withCount('items')->with('warehouse:id,code,name,is_active,deleted_at')]);
    }

    public function productStockInventoryItem(Product $product, int $inventoryId): StockInventoryItem
    {
        $inventory = StockInventory::query()
            ->whereHas('items', fn (Builder $items): Builder => $items->where('product_id', $product->id))
            ->withCount('items')
            ->with('warehouse:id,code,name,is_active,deleted_at')
            ->lockForUpdate()
            ->findOrFail($inventoryId);

        return $inventory->items()->where('product_id', $product->id)->lockForUpdate()->firstOrFail()
            ->setRelation('inventory', $inventory);
    }

    public function createProductStockInventory(array $inventoryAttributes, array $itemAttributes): StockInventoryItem
    {
        $inventory = StockInventory::query()->create($inventoryAttributes);
        $item = $inventory->items()->create($itemAttributes);

        return $item->setRelation('inventory', $inventory->loadCount('items')->load('warehouse:id,code,name,is_active,deleted_at'));
    }

    public function saveProductStockInventory(StockInventoryItem $item): void
    {
        $item->inventory->save();
        $item->save();
    }

    public function withLockedTrackedProducts(Closure $operation): StockInventory
    {
        return DB::transaction(fn (): StockInventory => $operation(
            Product::query()->where('track_stock', true)->orderBy('id')->lockForUpdate()->get(['id']),
        ), 3);
    }

    public function withLockedTrackedProductsForAdjustment(Closure $operation): StockAdjustment
    {
        return DB::transaction(fn (): StockAdjustment => $operation(
            Product::query()->where('track_stock', true)->orderBy('id')->lockForUpdate()->get(['id', 'code', 'name', 'track_stock']),
        ), 3);
    }

    public function withLockedFullStockInventory(int $inventoryId, Closure $operation): StockInventory
    {
        return DB::transaction(function () use ($inventoryId, $operation): StockInventory {
            Product::withTrashed()->whereIn('id', StockInventoryItem::query()
                ->where('stock_inventory_id', $inventoryId)->select('product_id'))
                ->orderBy('id')->lockForUpdate()->get(['id']);

            $inventory = StockInventory::query()->where('type', StockInventoryType::FULL->value)
                ->lockForUpdate()->findOrFail($inventoryId);

            return $operation($this->loadInventoryContents($inventory));
        }, 3);
    }

    public function stockInventory(int $inventoryId, ?StockInventoryType $type = null): StockInventory
    {
        return $this->loadInventoryContents(StockInventory::query()
            ->when($type, fn (Builder $query, StockInventoryType $inventoryType): Builder => $query->where('type', $inventoryType->value))
            ->findOrFail($inventoryId));
    }

    public function inventoryStocks(int $warehouseId, array $productIds): Collection
    {
        return Stock::query()->where('warehouse_id', $warehouseId)->whereIntegerInRaw('product_id', $productIds)
            ->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id');
    }

    public function createFullStockInventory(array $inventoryAttributes, array $items): StockInventory
    {
        $inventory = StockInventory::query()->create($inventoryAttributes);
        $inventory->items()->createMany($items);

        return $this->loadInventoryContents($inventory);
    }

    public function saveFullStockInventory(StockInventory $inventory): void
    {
        $inventory->save();

        foreach ($inventory->items as $item) {
            if ($item->isDirty()) {
                $item->save();
            }
        }
    }

    private function loadInventoryContents(StockInventory $inventory): StockInventory
    {
        return $inventory->load([
            'warehouse:id,code,name,is_active,deleted_at',
            'items' => fn (HasMany $items): HasMany => $items->orderBy('product_id'),
            'items.product:id,base_unit_id,code,name,track_stock,deleted_at',
            'items.product.baseUnit:id,name',
        ]);
    }

    public function productStockAdjustments(Product $product, int $page): Paginator
    {
        return StockAdjustmentItem::query()->where('product_id', $product->id)
            ->with(['adjustment' => fn (BelongsTo $adjustment): BelongsTo => $adjustment->withCount('items')
                ->with(['warehouse:id,code,name,is_active,deleted_at', 'inventory:id,reference'])])
            ->latest('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productAdjustmentWarehouses(Product $product): Collection
    {
        return Warehouse::query()->where('is_active', true)
            ->select(['id', 'code', 'name'])
            ->addSelect(['available_quantity' => Stock::query()->select('quantity')
                ->whereColumn('warehouse_id', 'warehouses.id')->where('product_id', $product->id)])
            ->withCasts(['available_quantity' => 'decimal:6'])
            ->orderByDesc('is_main')->orderBy('name')->orderBy('id')
            ->get();
    }

    public function productStockAdjustmentItem(Product $product, int $adjustmentId): StockAdjustmentItem
    {
        $adjustment = StockAdjustment::query()
            ->whereHas('items', fn (Builder $items): Builder => $items->where('product_id', $product->id))
            ->withCount('items')
            ->with(['warehouse:id,code,name,is_active,deleted_at', 'inventory:id,reference'])
            ->lockForUpdate()
            ->findOrFail($adjustmentId);

        return $adjustment->items()->where('product_id', $product->id)->lockForUpdate()->firstOrFail()
            ->setRelation('adjustment', $adjustment);
    }

    public function createProductStockAdjustment(array $adjustmentAttributes, array $itemAttributes): StockAdjustmentItem
    {
        $adjustment = StockAdjustment::query()->create($adjustmentAttributes);
        $item = $adjustment->items()->create($itemAttributes);

        return $item->setRelation('adjustment', $adjustment->loadCount('items')->load(['warehouse:id,code,name,is_active,deleted_at', 'inventory:id,reference']));
    }

    public function saveProductStockAdjustment(StockAdjustmentItem $item): void
    {
        $item->adjustment->save();
        $item->save();
    }

    public function withLockedFullStockAdjustment(int $adjustmentId, Closure $operation): StockAdjustment
    {
        return DB::transaction(function () use ($adjustmentId, $operation): StockAdjustment {
            $productIds = StockAdjustmentItem::query()->where('stock_adjustment_id', $adjustmentId)->orderBy('product_id')->pluck('product_id');
            Product::withTrashed()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get(['id']);
            $adjustment = StockAdjustment::query()->whereNull('stock_inventory_id')->withCount('items')
                ->lockForUpdate()->findOrFail($adjustmentId);
            $adjustment->load(['warehouse:id,code,name,is_active,deleted_at', 'items' => fn (HasMany $items): HasMany => $items->orderBy('product_id'), 'items.product:id,base_unit_id,code,name,track_stock,deleted_at', 'items.product.baseUnit:id,name']);

            return $operation($adjustment);
        }, 3);
    }

    public function fullStockAdjustment(int $adjustmentId): StockAdjustment
    {
        return StockAdjustment::query()->whereNull('stock_inventory_id')->withCount('items')
            ->with(['warehouse:id,code,name,is_active,deleted_at', 'items' => fn (HasMany $items): HasMany => $items->orderBy('product_id'), 'items.product:id,base_unit_id,code,name,track_stock,deleted_at', 'items.product.baseUnit:id,name'])
            ->findOrFail($adjustmentId);
    }

    public function createFullStockAdjustment(array $attributes, array $items): StockAdjustment
    {
        $adjustment = StockAdjustment::query()->create($attributes);
        $adjustment->items()->createMany($items);

        return $adjustment->loadCount('items')->load(['warehouse:id,code,name,is_active,deleted_at', 'items' => fn (HasMany $query): HasMany => $query->orderBy('product_id'), 'items.product:id,base_unit_id,code,name,track_stock,deleted_at', 'items.product.baseUnit:id,name']);
    }

    public function saveFullStockAdjustment(StockAdjustment $adjustment): void
    {
        $adjustment->save();
        foreach ($adjustment->items as $item) {
            if ($item->isDirty()) {
                $item->save();
            }
        }
    }

    public function fullStockAdjustmentWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderByDesc('is_main')->orderBy('name')->orderBy('id')->get(['id', 'code', 'name']);
    }

    public function trackedProductsForWarehouse(int $warehouseId): Collection
    {
        return Product::query()->where('track_stock', true)->with(['baseUnit:id,name', 'stocks' => fn (HasMany $stocks): HasMany => $stocks->where('warehouse_id', $warehouseId)])
            ->orderBy('name')->orderBy('id')->get(['id', 'base_unit_id', 'code', 'name', 'track_stock']);
    }

    public function paginateFullStockAdjustments(array $filters, int $perPage): LengthAwarePaginator
    {
        return StockAdjustment::query()->whereNull('stock_inventory_id')->withCount('items')
            ->with(['warehouse:id,code,name,is_active,deleted_at'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['warehouse_code'] ?? null, fn (Builder $query, string $code): Builder => $query->whereHas('warehouse', fn (Builder $warehouse): Builder => $warehouse->where('code', $code)))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $pattern = "%{$search}%";
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->where('reference', 'like', $pattern)->orWhere('reason', 'like', $pattern)
                        ->orWhereHas('items.product', fn (Builder $product): Builder => $product->where('name', 'like', $pattern)->orWhere('code', 'like', $pattern));
                });
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('adjustment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('adjustment_date', '<=', $date))
            ->latest('adjustment_date')->latest('id')->paginate($perPage);
    }

    public function productMovements(int $productId, int $page, ?int $stockId = null, ?int $perPage = null, ?string $search = null): Paginator
    {
        $query = $this->stockMovementsQuery()
            ->whereHas('stock', fn (Builder $query) => $query->where('product_id', $productId))
            ->when($stockId !== null, fn (Builder $query): Builder => $query->where('stock_id', $stockId))
            ->when($search !== null, function (Builder $query) use ($search): void {
                $pattern = "%{$search}%";

                $query->where(fn (Builder $query): Builder => $query->whereLike('reference', $pattern)
                    ->orWhereLike('reason', $pattern)
                    ->orWhereLike('notes', $pattern));
            });

        return $perPage === null
            ? $query->simplePaginate(15, ['*'], 'page', $page)
            : $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function paginateStockMovements(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->stockMovementsQuery()
            ->with(['stock.product:id,code,name,deleted_at', 'createdBy:id,name'])
            ->when(isset($filters['warehouse_code']), fn (Builder $query): Builder => $query->whereHas(
                'stock.warehouse',
                fn (Builder $warehouse): Builder => $warehouse->where('code', $filters['warehouse_code']),
            ))
            ->when(isset($filters['user_id']), fn (Builder $query): Builder => $query->where('created_by', $filters['user_id']))
            ->when(isset($filters['type']), fn (Builder $query): Builder => $query->where('type', $filters['type']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('occurred_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('occurred_at', '<=', $filters['date_to']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.$filters['search'].'%';

                $query->where(fn (Builder $query): Builder => $query->whereLike('reference', $pattern)
                    ->orWhereHas('stock.product', fn (Builder $product): Builder => $product
                        ->whereLike('name', $pattern)
                        ->orWhereLike('code', $pattern)));
            })
            ->paginate($perPage);
    }

    public function stockWarehouseFilterOptions(): array
    {
        return Warehouse::withTrashed()->orderBy('name')->orderBy('code')->get(['code', 'name'])
            ->map(fn (Warehouse $warehouse): array => $warehouse->only(['code', 'name']))->all();
    }

    public function stockMovementFilterUsers(): Collection
    {
        return User::withTrashed()
            ->whereIn('id', StockMovement::query()->select('created_by'))
            ->orderBy('name')->orderBy('matricule')
            ->get(['id', 'matricule', 'name']);
    }

    private function stockMovementsQuery(): Builder
    {
        return StockMovement::query()
            ->with('stock.warehouse:id,code,name')
            ->latest('occurred_at')
            ->latest('id');
    }

    public function productPrices(Product $product, int $page, array $filters = []): Paginator
    {
        $warehouseCode = $filters['warehouse_code'] ?? null;

        return $this->productPricesQuery($product)
            ->with(['productUnit:id,code,name', 'warehouse:id,code,name,is_active,deleted_at'])
            ->when($warehouseCode !== null, fn (Builder $query) => $query->whereHas(
                'warehouse',
                fn (Builder $warehouse) => $warehouse->where('code', $warehouseCode),
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('effective_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('effective_at', '<=', $date))
            ->orderBy('product_unit_id')
            ->orderBy('warehouse_id')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productPriceHistory(Product $product, int $page, int $perPage, array $filters): LengthAwarePaginator
    {
        return $this->productPriceHistoryQuery($product)
            ->with([
                'changedBy:id,name',
                'price:id,product_unit_id,warehouse_id',
                'price.productUnit:id,code,name',
                'price.warehouse:id,code,name',
            ])
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('effective_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('effective_at', '<=', $filters['date_to']))
            ->when(isset($filters['unit_code']), fn (Builder $query): Builder => $query->whereRelation('price.productUnit', 'code', $filters['unit_code']))
            ->when(isset($filters['user_id']), fn (Builder $query): Builder => $query->where('changed_by', $filters['user_id']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters): void {
                $pattern = '%'.$filters['search'].'%';

                $query->where(fn (Builder $query): Builder => $query->whereLike('reason', $pattern)
                    ->orWhereHas('price.productUnit', fn (Builder $unit): Builder => $unit->whereLike('name', $pattern)->orWhereLike('code', $pattern))
                    ->orWhereHas('price.warehouse', fn (Builder $warehouse): Builder => $warehouse->whereLike('name', $pattern)->orWhereLike('code', $pattern))
                    ->orWhereHas('changedBy', fn (Builder $user): Builder => $user->whereLike('name', $pattern)->orWhereLike('matricule', $pattern)));
            })
            ->latest('effective_at')
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function productPriceHistoryFilterUnits(Product $product): Collection
    {
        return $product->productUnits()->withTrashed()
            ->whereHas('prices.history')
            ->orderBy('name')->orderBy('code')
            ->get(['code', 'name']);
    }

    public function productPriceHistoryFilterUsers(Product $product): Collection
    {
        return User::withTrashed()
            ->whereIn('id', $this->productPriceHistoryQuery($product)->select('changed_by'))
            ->orderBy('name')->orderBy('matricule')
            ->get(['id', 'matricule', 'name']);
    }

    /** @return Builder<ProductPriceHistory> */
    private function productPriceHistoryQuery(Product $product): Builder
    {
        return ProductPriceHistory::query()
            ->whereIn('product_price_id', $this->productPricesQuery($product)->select('id'));
    }

    public function activeProductWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderByDesc('is_main')->orderBy('name')->orderBy('id')
            ->get(['id', 'code', 'name', 'is_main']);
    }

    public function productPriceFilterWarehouseOptions(Product $product): Collection
    {
        return Warehouse::withTrashed()
            ->whereIn('id', $this->productPricesQuery($product)->select('warehouse_id'))
            ->orderBy('name')
            ->orderBy('id')
            ->get(['code', 'name']);
    }

    public function availablePriceWarehouse(?int $warehouseId): ?Warehouse
    {
        $warehouses = Warehouse::query()->where('is_active', true);
        if ($warehouseId !== null) {
            return $warehouses->find($warehouseId);
        }

        $options = $warehouses->orderByDesc('is_main')->orderBy('id')->limit(2)->get();
        $warehouse = $options->first();

        return $warehouse && ($warehouse->is_main || $options->count() === 1) ? $warehouse : null;
    }

    public function productPriceById(Product $product, int $id): ProductPrice
    {
        return $this->productPricesQuery($product)->findOrFail($id);
    }

    public function productPriceForWarehouse(ProductUnit $unit, int $warehouseId): ProductPrice
    {
        return $unit->prices()->firstOrNew(['warehouse_id' => $warehouseId]);
    }

    /** @return Builder<ProductPrice> */
    private function productPricesQuery(Product $product): Builder
    {
        return ProductPrice::query()
            ->whereIn('product_unit_id', $product->productUnits()->withTrashed()->select('product_units.id'));
    }

    public function createProduct(array $attributes, array $prices, ?int $warehouseId): void
    {
        DB::transaction(function () use ($attributes, $prices, $warehouseId): void {
            $product = Product::query()->create($attributes);
            $baseUnit = $this->ensureBaseProductUnit($product);
            if ($warehouseId !== null) {
                $price = $this->productPriceForWarehouse($baseUnit, $warehouseId);
                $this->saveProductPrice($price, $prices, $attributes['created_by']);
            }
        });
    }

    public function updateProduct(int $id, array $attributes): ?string
    {
        return DB::transaction(function () use ($id, $attributes): ?string {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $previousImage = $product->image;
            $product->update($attributes);

            return $product->wasChanged('image') ? $previousImage : null;
        });
    }

    public function deleteProduct(int $id): void
    {
        DB::transaction(function () use ($id): void {
            Product::query()->lockForUpdate()->findOrFail($id)->delete();
        });
    }

    public function ensureBaseProductUnit(Product $product): ProductUnit
    {
        return $product->baseProductUnit()->firstOrCreate([], fn (): array => [
            'unit_id' => $product->base_unit_id,
            'code' => 'BASE-'.Str::ulid(),
            'name' => $product->baseUnit->name,
            'is_base' => true,
            'is_active' => true,
            'is_default' => $product->productUnits()->where('is_default', true)->doesntExist(),
        ]);
    }

    /** @param array{purchase_price: string|int|float|null, reference_price: string|int|float|null} $prices */
    public function saveProductPrice(ProductPrice $price, array $prices, int $actorId, ?string $reason = null, ?bool $isActive = null): void
    {
        $price->fill($prices);
        $effectiveAt = now();
        $currency = $price->currency ?? $this->productCurrency();
        $changes = [];

        foreach (['purchase_price' => ProductPriceType::PURCHASE, 'reference_price' => ProductPriceType::REFERENCE] as $field => $type) {
            $previous = $price->getOriginal($field);
            $current = $price->getAttribute($field);
            if ($previous !== $current) {
                $changes[] = [
                    'price_type' => $type->value,
                    'old_price' => $previous,
                    'new_price' => $current,
                    'currency' => $currency,
                    'reason' => $reason,
                    'changed_by' => $actorId,
                    'effective_at' => $effectiveAt,
                ];
            }
        }

        if ($isActive !== null) {
            $price->is_active = $isActive;
        }
        if ($changes === [] && (! $price->exists || ! $price->isDirty('is_active'))) {
            return;
        }

        $price->fill([
            'currency' => $currency,
            $price->exists ? 'updated_by' : 'created_by' => $actorId,
        ]);
        if ($changes !== []) {
            $price->effective_at = $effectiveAt;
        }
        $price->save();
        if ($changes !== []) {
            $price->history()->createMany($changes);
        }
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Category::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Category::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function hasChildren(Category $category): bool
    {
        return Category::query()->where('parent_id', $category->id)->exists();
    }

    public function createCategory(array $attributes): Category
    {
        return Category::query()->create($attributes)->load('parent:id,name');
    }

    public function updateCategory(Category $category, array $attributes): Category
    {
        $category->fill($attributes)->save();

        return $category->refresh()->load('parent:id,name');
    }

    public function deleteCategory(Category $category): void
    {
        $category->delete();
    }

    public function restoreCategory(Category $category): Category
    {
        $category->restore();

        return $category->refresh()->load('parent:id,name');
    }
}
