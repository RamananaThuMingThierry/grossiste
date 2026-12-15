<?php

namespace App\Repositories;

use App\Enums\ProductPriceType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
            ->with(['baseUnit:id,name', 'brand:id,code,name', 'baseProductUnit.price'])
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
            ->with(['category:id,name', 'baseUnit:id,name', 'brand:id,code,name', 'baseProductUnit.price'])
            ->findOrFail($id);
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

    private function ensureBaseProductUnit(Product $product): ProductUnit
    {
        return $product->baseProductUnit()->firstOrCreate([], [
            'unit_id' => $product->base_unit_id,
            'is_base' => true,
            'is_default' => true,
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
