<?php

namespace App\Repositories;

use App\Enums\ProductPriceType;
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
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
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
            ->with('parent:id,name')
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
            ])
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
        return $product->productUnits()->orderBy('name')->orderBy('id')->get(['id', 'code', 'name']);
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
            ->with('warehouse:id,code,name')
            ->orderBy('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productMovements(int $productId, int $page): Paginator
    {
        return StockMovement::query()
            ->whereHas('stock', fn (Builder $query) => $query->where('product_id', $productId))
            ->with('stock.warehouse:id,code,name')
            ->latest('occurred_at')
            ->latest('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function productPriceHistory(ProductPrice $price, int $page): Paginator
    {
        return $price->history()
            ->with('changedBy:id,name')
            ->latest('effective_at')
            ->latest('id')
            ->simplePaginate(15, ['*'], 'page', $page);
    }

    public function createProduct(array $attributes, array $prices): void
    {
        DB::transaction(function () use ($attributes, $prices): void {
            $product = Product::query()->create($attributes);
            $this->saveProductPrices($this->ensureBaseProductUnit($product), $prices, $attributes['created_by']);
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

    public function updateProductPrices(int $id, array $prices, int $actorId, ?string $reason): void
    {
        DB::transaction(function () use ($id, $prices, $actorId, $reason): void {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $this->saveProductPrices($this->ensureBaseProductUnit($product), $prices, $actorId, $reason);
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
            'is_default' => $product->productUnits()->where('is_default', true)->doesntExist(),
        ]);
    }

    /** @param array{purchase_price: string|int|float|null, reference_price: string|int|float|null} $prices */
    private function saveProductPrices(ProductUnit $unit, array $prices, int $actorId, ?string $reason = null): void
    {
        $price = $unit->price()->firstOrNew();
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

        if ($changes === []) {
            return;
        }

        $price->fill([
            'currency' => $currency,
            'effective_at' => $effectiveAt,
            $price->exists ? 'updated_by' : 'created_by' => $actorId,
        ]);
        $unit->price()->save($price);
        $price->history()->createMany($changes);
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
