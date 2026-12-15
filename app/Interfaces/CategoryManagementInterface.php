<?php

namespace App\Interfaces;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

interface CategoryManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCategories(array $filters, int $perPage): LengthAwarePaginator;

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

    public function productStocks(int $productId, int $page): Paginator;

    public function productMovements(int $productId, int $page): Paginator;

    public function productPriceHistory(ProductPrice $price, int $page): Paginator;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{purchase_price: string|int|float|null, reference_price: string|int|float|null}  $prices
     */
    public function createProduct(array $attributes, array $prices): void;

    /** @param array<string, mixed> $attributes */
    public function updateProduct(int $id, array $attributes): ?string;

    /** @param array{purchase_price: string|int|float|null, reference_price: string|int|float|null} $prices */
    public function updateProductPrices(int $id, array $prices, int $actorId, ?string $reason): void;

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
