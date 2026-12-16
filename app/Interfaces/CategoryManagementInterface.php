<?php

namespace App\Interfaces;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductPackaging;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Unit;
use Closure;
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
