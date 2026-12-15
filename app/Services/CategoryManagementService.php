<?php

namespace App\Services;

use App\Interfaces\CategoryManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CategoryManagementService
{
    public function __construct(private CategoryManagementInterface $categoryRepository) {}

    /** @param array<string, mixed> $filters */
    public function categories(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->categoryRepository->paginateCategories($filters, $perPage);
    }

    public function parentOptions(): array
    {
        return $this->categoryRepository->categoriesForParentSelect()
            ->map(fn (Category $category): array => [
                'encrypted_id' => $category->encrypted_id,
                'code' => $category->code,
                'name' => $category->name,
            ])
            ->all();
    }

    public function categoryDetails(string $encryptedId): Category
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->categoryRepository->categoryDetailsById($id, true)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'La catégorie sélectionnée est introuvable.',
            ]);
    }

    /** @return list<array{encrypted_id: string, code: string, name: string, symbol: string}> */
    public function productUnitOptions(): array
    {
        return $this->categoryRepository->activeProductUnits()
            ->map(fn (Unit $unit): array => [
                'encrypted_id' => $unit->encrypted_id,
                'code' => $unit->code,
                'name' => $unit->name,
                'symbol' => $unit->symbol,
            ])
            ->all();
    }

    /** @return list<array{encrypted_id: string, code: string, name: string}> */
    public function productBrandOptions(): array
    {
        return $this->categoryRepository->activeProductBrands()
            ->map(fn (Brand $brand): array => [
                'encrypted_id' => $brand->encrypted_id,
                'code' => $brand->code,
                'name' => $brand->name,
            ])
            ->all();
    }

    public function productCurrency(): string
    {
        return $this->categoryRepository->productCurrency();
    }

    public function managedProduct(string $encryptedId): Product
    {
        $productId = $this->decryptId($encryptedId, 'product_encrypted_id');

        return $this->categoryRepository->managedProductById($productId);
    }

    public function managedProductEntries(Product $product, string $tab, int $page): ?Paginator
    {
        $price = $product->baseProductUnit?->price;

        return match ($tab) {
            'stock' => $this->categoryRepository->productStocks($product->id, $page),
            'movements' => $this->categoryRepository->productMovements($product->id, $page),
            'price-history' => $price ? $this->categoryRepository->productPriceHistory($price, $page) : null,
            default => null,
        };
    }

    /** @param array<string, mixed> $data */
    public function saveProduct(array $data, int $userId): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'] ?? null, 'product_encrypted_id');
        $attributes = [
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'reference' => $data['reference'] ?? null,
        ];

        if ($productId === null) {
            $attributes += $this->newProductAssignment($data, $userId);
        }

        foreach (['track_stock', 'is_active'] as $field) {
            if (array_key_exists($field, $data) || $productId === null) {
                $attributes[$field] = (bool) ($data[$field] ?? true);
            }
        }

        if (array_key_exists('brand_encrypted_id', $data)) {
            $brandId = $this->decryptId($data['brand_encrypted_id'], 'brand_encrypted_id');
            if ($brandId !== null && ! $this->categoryRepository->activeProductBrandExists($brandId)) {
                throw ValidationException::withMessages(['brand_encrypted_id' => 'La marque sélectionnée est indisponible.']);
            }
            $attributes['brand_id'] = $brandId;
        }

        $slug = $data['slug'] ?? null;
        if ($slug === null) {
            $slugPrefix = Str::limit(Str::slug($data['name']) ?: 'produit', 228, '');
            $slug = rtrim($slugPrefix, '-').'-'.strtolower((string) Str::ulid());
        }
        $attributes['slug'] = $slug;

        $image = $data['image'] ?? null;
        $imagePath = $image?->store('products', 'public');
        if ($imagePath === false) {
            throw ValidationException::withMessages(['image' => 'L’image du produit n’a pas pu être enregistrée.']);
        }
        if ($imagePath !== null) {
            $attributes['image'] = $imagePath;
        }

        $previousImage = null;
        try {
            if ($productId === null) {
                $this->categoryRepository->createProduct($attributes, [
                    'purchase_price' => $data['purchase_price'] ?? null,
                    'reference_price' => $data['reference_price'] ?? null,
                ]);
            } else {
                $previousImage = $this->categoryRepository->updateProduct($productId, $attributes);
            }
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(
                    $this->categoryRepository->productCodeExists($data['code'], $productId)
                        ? ['code' => 'Ce code produit est déjà utilisé.']
                        : ['slug' => 'Ce slug produit est déjà utilisé.'],
                );
            }

            throw $exception;
        }

        if ($previousImage !== null) {
            Storage::disk('public')->delete($previousImage);
        }
    }

    /** @param array{product_encrypted_id: string, purchase_price: string|int|float|null, reference_price: string|int|float|null, reason?: ?string} $data */
    public function updateProductPrices(array $data, int $userId): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $this->categoryRepository->updateProductPrices($productId, [
            'purchase_price' => $data['purchase_price'],
            'reference_price' => $data['reference_price'],
        ], $userId, $data['reason'] ?? null);
    }

    public function deleteProduct(string $encryptedId): void
    {
        $this->categoryRepository->deleteProduct($this->decryptId($encryptedId, 'product_encrypted_id'));
    }

    /**
     * @param  array{category_encrypted_id: string, base_unit_encrypted_id: string}  $data
     * @return array{category_id: int, base_unit_id: int, created_by: int}
     */
    private function newProductAssignment(array $data, int $userId): array
    {
        $categoryId = $this->decryptId($data['category_encrypted_id'], 'category_encrypted_id');
        $category = $this->categoryRepository->categoryById($categoryId);
        if ($category === null || $category->parent_id === null || ! $category->is_active) {
            throw ValidationException::withMessages([
                'category_encrypted_id' => 'La sous-catégorie sélectionnée est indisponible.',
            ]);
        }

        $unitId = $this->decryptId($data['base_unit_encrypted_id'], 'base_unit_encrypted_id');
        if ($this->categoryRepository->activeProductUnitById($unitId) === null) {
            throw ValidationException::withMessages([
                'base_unit_encrypted_id' => 'L’unité de base sélectionnée est indisponible.',
            ]);
        }

        return ['category_id' => $categoryId, 'base_unit_id' => $unitId, 'created_by' => $userId];
    }

    /** @param array<string, mixed> $data */
    public function createCategory(array $data): Category
    {
        $attributes = $this->prepareAttributes($data);
        $attributes['image'] = $this->storeImage($data['image'] ?? null);

        return $this->categoryRepository->createCategory($attributes);
    }

    /** @param array<string, mixed> $data */
    public function updateCategory(string $encryptedId, array $data): Category
    {
        $category = $this->findCategory($encryptedId);
        $oldImage = $category->image;
        $attributes = $this->prepareAttributes($data, $category);
        $newImage = $this->storeImage($data['image'] ?? null);

        if ($newImage !== null) {
            $attributes['image'] = $newImage;
        }

        $updatedCategory = $this->categoryRepository->updateCategory($category, $attributes);

        if ($newImage !== null && $oldImage !== null) {
            Storage::disk('public')->delete($oldImage);
        }

        return $updatedCategory;
    }

    public function deleteCategory(string $encryptedId): void
    {
        $category = $this->findCategory($encryptedId);

        if ($this->categoryRepository->hasChildren($category)) {
            throw ValidationException::withMessages([
                'category' => 'Cette catégorie contient des sous-catégories et ne peut pas être supprimée.',
            ]);
        }

        $this->categoryRepository->deleteCategory($category);
    }

    public function restoreCategory(string $encryptedId): Category
    {
        $category = $this->findCategory($encryptedId, true);

        if (! $category->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cette catégorie n’est pas supprimée.',
            ]);
        }

        if ($category->parent_id !== null) {
            $parent = $this->categoryRepository->categoryById($category->parent_id);
            if ($parent === null || ! $parent->is_active) {
                throw ValidationException::withMessages([
                    'encrypted_id' => 'La catégorie parente doit être active avant cette restauration.',
                ]);
            }
        }

        return $this->categoryRepository->restoreCategory($category);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Category $category = null): array
    {
        $parentId = $this->decryptId($data['parent_encrypted_id'] ?? null, 'parent_encrypted_id');
        $this->assertValidParent($parentId, $category);

        $code = trim($data['code']);
        if ($this->categoryRepository->codeExists($code, $category?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'parent_id' => $parentId,
            'code' => $code,
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug(($data['slug'] ?? '') ?: $data['name'], $category?->id),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function assertValidParent(?int $parentId, ?Category $category): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = $this->categoryRepository->categoryById($parentId);
        if ($parent === null || ! $parent->is_active) {
            throw ValidationException::withMessages([
                'parent_encrypted_id' => 'La catégorie parente sélectionnée est indisponible.',
            ]);
        }

        while ($parent !== null) {
            if ($category !== null && $parent->is($category)) {
                throw ValidationException::withMessages([
                    'parent_encrypted_id' => 'Une catégorie ne peut pas être son propre parent ou dépendre de sa descendance.',
                ]);
            }

            $parent = $parent->parent_id === null
                ? null
                : $this->categoryRepository->categoryById($parent->parent_id);
        }
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($value);
        if ($baseSlug === '') {
            $baseSlug = 'categorie';
        }

        $slug = $baseSlug;
        $suffix = 2;
        while ($this->categoryRepository->slugExists($slug, $ignoreId)) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function storeImage(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('categories', 'public');
    }

    private function findCategory(string $encryptedId, bool $withTrashed = false): Category
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->categoryRepository->categoryById($id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'La catégorie sélectionnée est introuvable.',
            ]);
    }

    private function decryptId(?string $encryptedId, string $field): ?int
    {
        if ($encryptedId === null || $encryptedId === '') {
            return null;
        }

        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
