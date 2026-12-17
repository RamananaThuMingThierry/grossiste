<?php

namespace App\Services;

use App\Enums\StockInventoryStatus;
use App\Enums\StockMovementType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class CategoryManagementService
{
    private const string ProductImageDirectory = 'products/gallery';

    public function __construct(private CategoryManagementInterface $categoryRepository) {}

    /** @param array<string, mixed> $filters */
    public function categories(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->categoryRepository->paginateCategories($filters, $perPage);
    }

    /** @param array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string} $filters */
    public function catalogueProducts(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->categoryRepository->paginateCatalogueProducts($filters, $perPage);
    }

    /** @param array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string, warehouse_code?: ?string, category_code?: ?string} $filters */
    public function productStockCatalogue(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->categoryRepository->paginateProductStockCatalogue($filters, $perPage);
    }

    /** @return array{warehouses: list<array{code: string, name: string}>, categories: list<array{code: string, name: string}>} */
    public function productStockFilterOptions(): array
    {
        return $this->categoryRepository->productStockFilterOptions();
    }

    /**
     * @param  array{search?: ?string, warehouse_code?: ?string, user_encrypted_id?: ?string, type?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     * @return array{movements: LengthAwarePaginator, filter_options: array{warehouses: list<array{code: string, name: string}>, users: list<array{encrypted_id: string, name: string, matricule: string}>, types: list<array{value: string, label: string}>}}
     */
    public function stockMovements(array $filters, int $perPage): array
    {
        $selectedUser = $filters['user_encrypted_id'] ?? null;
        $selectedUserId = $this->decryptId($selectedUser, 'user_encrypted_id');
        unset($filters['user_encrypted_id']);

        return [
            'movements' => $this->categoryRepository->paginateStockMovements([...$filters, 'user_id' => $selectedUserId], $perPage),
            'filter_options' => [
                'warehouses' => $this->categoryRepository->stockWarehouseFilterOptions(),
                'users' => $this->categoryRepository->stockMovementFilterUsers()
                    ->map(fn (User $user): array => [
                        'encrypted_id' => $user->id === $selectedUserId ? $selectedUser : $user->encrypted_id,
                        'name' => $user->name,
                        'matricule' => $user->matricule,
                    ])->all(),
                'types' => array_map(fn (StockMovementType $type): array => ['value' => $type->value, 'label' => $type->label()], StockMovementType::cases()),
            ],
        ];
    }

    /**
     * @param  array{search?: ?string, warehouse_code?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     * @return array{inventories: LengthAwarePaginator, filter_options: array{warehouses: list<array{code: string, name: string}>, statuses: list<array{value: string, label: string}>}}
     */
    public function stockInventories(array $filters, int $perPage): array
    {
        return [
            'inventories' => $this->categoryRepository->paginateStockInventories($filters, $perPage),
            'filter_options' => [
                'warehouses' => $this->categoryRepository->stockWarehouseFilterOptions(),
                'statuses' => array_map(fn (StockInventoryStatus $status): array => ['value' => $status->value, 'label' => $status->label()], StockInventoryStatus::cases()),
            ],
        ];
    }

    /** @return array{total: int, active: int, inactive: int, categories: int} */
    public function productCatalogueSummary(): array
    {
        return $this->categoryRepository->productCatalogueSummary();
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
    public function productAssignmentUnitOptions(Product $product): array
    {
        return $this->categoryRepository->productAssignmentUnitOptions($product)
            ->map(fn (ProductUnit $unit): array => $unit->only(['encrypted_id', 'code', 'name']))
            ->all();
    }

    /** @return list<array{encrypted_id: string, code: string, name: string, is_base: bool}> */
    public function productPriceUnitOptions(Product $product): array
    {
        return $this->categoryRepository->productAssignmentUnitOptions($product)
            ->filter(fn (ProductUnit $unit): bool => $unit->is_active)
            ->map(fn (ProductUnit $unit): array => $unit->only(['encrypted_id', 'code', 'name', 'is_base']))
            ->values()
            ->all();
    }

    /** @return list<array{encrypted_id: string, code: string, name: string, is_main: bool}> */
    public function productWarehouseOptions(): array
    {
        return $this->categoryRepository->activeProductWarehouses()
            ->map(fn (Warehouse $warehouse): array => $warehouse->only(['encrypted_id', 'code', 'name', 'is_main']))
            ->all();
    }

    /** @return list<array{code: string, name: string}> */
    public function productPriceFilterWarehouseOptions(Product $product): array
    {
        return $this->categoryRepository->productPriceFilterWarehouseOptions($product)
            ->map(fn (Warehouse $warehouse): array => $warehouse->only(['code', 'name']))
            ->all();
    }

    /** @return list<array{encrypted_id: string, code: string, name: string}> */
    public function productStockWarehouseOptions(Product $product): array
    {
        if (! $product->track_stock) {
            return [];
        }

        return $this->categoryRepository->productStockWarehouseOptions($product)
            ->map(fn (Warehouse $warehouse): array => $warehouse->only(['encrypted_id', 'code', 'name']))
            ->all();
    }

    /** @return list<array{encrypted_id: string, code: string, name: string, available_quantity: string}> */
    public function productAdjustmentWarehouseOptions(Product $product): array
    {
        if (! $product->track_stock) {
            return [];
        }

        return $this->categoryRepository->productAdjustmentWarehouses($product)
            ->map(fn (Warehouse $warehouse): array => [
                ...$warehouse->only(['encrypted_id', 'code', 'name']),
                'available_quantity' => $warehouse->available_quantity ?? '0.000000',
            ])
            ->all();
    }

    /** @return array{history_unit_options: list<array{code: string, name: string}>, history_user_options: list<array{encrypted_id: string, name: string, matricule: string}>} */
    public function productPriceHistoryFilterOptions(Product $product, ?string $selectedUser): array
    {
        $selectedUserId = $this->decryptId($selectedUser, 'user_encrypted_id');

        return [
            'history_unit_options' => $this->categoryRepository->productPriceHistoryFilterUnits($product)
                ->map(fn (ProductUnit $unit): array => $unit->only(['code', 'name']))
                ->all(),
            'history_user_options' => $this->categoryRepository->productPriceHistoryFilterUsers($product)
                ->map(fn (User $user): array => [
                    'encrypted_id' => $user->id === $selectedUserId ? $selectedUser : $user->encrypted_id,
                    'name' => $user->name,
                    'matricule' => $user->matricule,
                ])
                ->all(),
        ];
    }

    /** @return list<array{encrypted_id: string, code: string, name: string}> */
    public function availableProductPackagingOptions(Product $product): array
    {
        return $this->categoryRepository->availableProductPackagingOptions($product)
            ->map(fn (Packaging $packaging): array => $packaging->only(['encrypted_id', 'code', 'name']))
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

    /** @param array{warehouse_code?: string|null, status?: string|null, date_from?: string|null, date_to?: string|null, search?: string|null, unit_code?: string|null, user_encrypted_id?: string|null, stock_encrypted_id?: string|null, per_page?: int|numeric-string|null} $filters */
    public function managedProductEntries(Product $product, string $tab, int $page, bool $archived = false, array $filters = []): ?Paginator
    {
        return match ($tab) {
            'prices' => $this->categoryRepository->productPrices($product, $page, $filters),
            'units' => $this->categoryRepository->productUnits($product, $page),
            'images' => $this->categoryRepository->productImages($product, $page),
            'barcodes' => $this->categoryRepository->productBarcodes($product, $page, $archived),
            'packagings' => $this->categoryRepository->productPackagings($product, $page),
            'stock' => $this->categoryRepository->productStocks($product->id, $page),
            'inventories' => $this->categoryRepository->productStockInventories($product, $page),
            'adjustments' => $this->categoryRepository->productStockAdjustments($product, $page),
            'movements' => $this->categoryRepository->productMovements(
                $product->id,
                $page,
                $this->decryptId($filters['stock_encrypted_id'] ?? null, 'stock_encrypted_id'),
                isset($filters['per_page']) ? (int) $filters['per_page'] : null,
                $filters['search'] ?? null,
            ),
            'price-history' => $this->categoryRepository->productPriceHistory($product, $page, (int) ($filters['per_page'] ?? 10), [
                ...$filters,
                'user_id' => $this->decryptId($filters['user_encrypted_id'] ?? null, 'user_encrypted_id'),
            ]),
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

        $prices = [
            'purchase_price' => $data['purchase_price'] ?? null,
            'reference_price' => $data['reference_price'] ?? null,
        ];
        $warehouseId = $productId === null && ($prices['purchase_price'] !== null || $prices['reference_price'] !== null)
            ? $this->resolvePriceWarehouse($data['warehouse_encrypted_id'] ?? null)
            : null;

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
                $this->categoryRepository->createProduct($attributes, $prices, $warehouseId);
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

    /**
     * @param array{
     *     product_encrypted_id: string, product_price_encrypted_id?: ?string, product_unit_encrypted_id?: ?string,
     *     warehouse_encrypted_id?: ?string, purchase_price: string|int|float|null, reference_price: string|int|float|null,
     *     is_active?: bool|string|int, reason?: ?string
     * } $data
     */
    public function updateProductPrices(array $data, int $userId, bool $creating = false): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $priceId = $this->decryptId($data['product_price_encrypted_id'] ?? null, 'product_price_encrypted_id');
        $unitId = $this->decryptId($data['product_unit_encrypted_id'] ?? null, 'product_unit_encrypted_id');
        $warehouseEncryptedId = $data['warehouse_encrypted_id'] ?? null;
        $prices = [
            'purchase_price' => $data['purchase_price'],
            'reference_price' => $data['reference_price'],
        ];
        $isActive = isset($data['is_active']) ? (bool) $data['is_active'] : null;
        $reason = $data['reason'] ?? null;
        if ($creating && $prices['purchase_price'] === null && $prices['reference_price'] === null) {
            throw ValidationException::withMessages(['purchase_price' => 'Renseignez au moins un prix.']);
        }

        $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($priceId, $unitId, $warehouseEncryptedId, $prices, $userId, $reason, $isActive, $creating): void {
            if ($priceId !== null) {
                $price = $this->categoryRepository->productPriceById($product, $priceId);
            } else {
                $warehouseId = $this->resolvePriceWarehouse($warehouseEncryptedId);
                $unit = $unitId === null
                    ? $this->categoryRepository->ensureBaseProductUnit($product)
                    : $this->categoryRepository->productUnitById($product, $unitId);

                $price = $this->categoryRepository->productPriceForWarehouse($unit, $warehouseId);
                if ($creating && $price->exists) {
                    throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Un tarif existe déjà pour cette unité et cet entrepôt.']);
                }
                if (! $price->exists && ! $unit->is_active) {
                    throw ValidationException::withMessages(['product_unit_encrypted_id' => 'Sélectionnez une unité active.']);
                }
            }

            $this->categoryRepository->saveProductPrice($price, $prices, $userId, $reason, $isActive);
        });
    }

    /**
     * @param array{
     *     product_encrypted_id: string, warehouse_encrypted_id?: string, stock_encrypted_id?: string,
     *     stock_version?: string, quantity: numeric, damaged_quantity: numeric, minimum_quantity: numeric,
     *     maximum_quantity?: numeric|null, reason?: string|null
     * } $data
     */
    public function saveProductStock(array $data, int $userId): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $stockId = $this->decryptId($data['stock_encrypted_id'] ?? null, 'stock_encrypted_id');
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'] ?? null, 'warehouse_encrypted_id');

        $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($data, $stockId, $warehouseId, $userId): void {
            if (! $product->track_stock) {
                throw ValidationException::withMessages(['product_encrypted_id' => 'Le suivi du stock est désactivé pour ce produit.']);
            }

            $stock = $stockId === null
                ? $this->categoryRepository->productStockForWarehouse($product, $warehouseId)
                : $this->categoryRepository->productStockById($product, $stockId);

            if (! $this->categoryRepository->stockWarehouseIsActive($stock->warehouse_id)) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
            }

            if ($stockId === null && $stock->exists) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le stock de ce produit est déjà initialisé dans cet entrepôt.']);
            }

            $this->applyProductStockChanges($stock, $data, $userId);
        });
    }

    /**
     * @param array{
     *     stock_version?: string, quantity: numeric, damaged_quantity: numeric, minimum_quantity: numeric,
     *     maximum_quantity?: numeric|null, reason?: string|null
     * } $data
     */
    private function applyProductStockChanges(Stock $stock, array $data, int $userId): void
    {
        $currentVersion = $stock->version();
        $quantityBefore = $stock->quantity ?? '0.000000';
        $damagedBefore = $stock->damaged_quantity ?? '0.000000';
        $stock->fill([
            'quantity' => $data['quantity'],
            'damaged_quantity' => $data['damaged_quantity'],
            'minimum_quantity' => $data['minimum_quantity'],
            'maximum_quantity' => $data['maximum_quantity'] ?? null,
        ]);

        if ($stock->exists && ! $stock->isDirty()) {
            return;
        }

        if ($stock->exists && $currentVersion !== $data['stock_version']) {
            throw new ConflictHttpException('Ce stock a été modifié depuis l’ouverture du formulaire. Actualisez les données avant de réessayer.');
        }

        $damagedChanged = $damagedBefore !== $stock->damaged_quantity;
        $movement = null;
        if (! $stock->exists || $quantityBefore !== $stock->quantity || $damagedChanged) {
            $reason = $data['reason'] ?? null;
            if ($stock->exists && $reason === null) {
                throw ValidationException::withMessages(['reason' => 'Indiquez le motif de la correction de stock.']);
            }

            $stock->last_movement_at = now();
            $movement = [
                'type' => $stock->exists ? StockMovementType::CORRECTION->value : StockMovementType::OPENING_BALANCE->value,
                'quantity_delta' => (string) BigDecimal::of($stock->quantity)->minus($quantityBefore),
                'quantity_before' => $quantityBefore,
                'quantity_after' => $stock->quantity,
                'reason' => $reason ?? 'Initialisation du stock.',
                'notes' => $damagedChanged ? "Quantité endommagée de {$damagedBefore} à {$stock->damaged_quantity}." : null,
                'created_by' => $userId,
                'occurred_at' => $stock->last_movement_at,
            ];
        }

        $this->categoryRepository->saveProductStock($stock, $movement);
    }

    private function resolvePriceWarehouse(?string $encryptedId): int
    {
        $warehouseId = $this->decryptId($encryptedId, 'warehouse_encrypted_id');
        $warehouse = $this->categoryRepository->availablePriceWarehouse($warehouseId);
        if ($warehouse === null) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif pour ces prix.']);
        }

        return $warehouse->id;
    }

    public function deleteProduct(string $encryptedId): void
    {
        $this->categoryRepository->deleteProduct($this->decryptId($encryptedId, 'product_encrypted_id'));
    }

    /** @param array<string, mixed> $data */
    public function saveProductUnit(array $data): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $productUnitId = $this->decryptId($data['product_unit_encrypted_id'] ?? null, 'product_unit_encrypted_id');
        $unitId = $this->decryptId($data['unit_encrypted_id'], 'unit_encrypted_id');

        try {
            $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($data, $productUnitId, $unitId): void {
                $productUnit = $productUnitId === null ? null : $this->categoryRepository->productUnitById($product, $productUnitId);
                $this->validateProductUnit($productUnit, $unitId, $data);

                $baseProductUnit = $this->categoryRepository->ensureBaseProductUnit($product);
                $wasDefault = $productUnit?->is_default;
                $isDefault = (bool) $data['is_default'] || ($productUnit?->is_base && $wasDefault);
                $savedUnit = $this->categoryRepository->saveProductUnit($product, $productUnit, [
                    'unit_id' => $unitId,
                    'code' => $data['code'],
                    'name' => $data['name'],
                    'conversion_factor' => $data['conversion_factor'],
                    'description' => $data['description'] ?? null,
                    'is_default' => $isDefault,
                    'is_active' => (bool) $data['is_active'],
                    'sort_order' => $data['sort_order'],
                ]);

                if ($isDefault) {
                    $this->categoryRepository->clearOtherDefaultProductUnits($product, $savedUnit);
                } elseif ($wasDefault) {
                    $this->categoryRepository->saveProductUnit($product, $baseProductUnit, ['is_default' => true]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'code' => 'Ce code ou cette combinaison d’unité et de facteur de conversion existe déjà.',
            ]);
        }
    }

    public function deleteProductUnit(string $productEncryptedId, string $productUnitEncryptedId): void
    {
        $productId = $this->decryptId($productEncryptedId, 'product_encrypted_id');
        $productUnitId = $this->decryptId($productUnitEncryptedId, 'product_unit_encrypted_id');

        $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($productUnitId): void {
            $productUnit = $this->categoryRepository->productUnitById($product, $productUnitId);
            if ($productUnit->is_base) {
                throw ValidationException::withMessages([
                    'product_unit_encrypted_id' => 'L’unité de base ne peut pas être supprimée.',
                ]);
            }

            $this->categoryRepository->deleteProductUnit($productUnit);

            if ($productUnit->is_default) {
                $baseProductUnit = $this->categoryRepository->ensureBaseProductUnit($product);
                $this->categoryRepository->saveProductUnit($product, $baseProductUnit, ['is_default' => true]);
            }
        });
    }

    /**
     * @param array{
     *     product_encrypted_id: string, product_image_encrypted_id?: string, product_unit_encrypted_id?: ?string,
     *     image?: ?UploadedFile, alt_text?: ?string, is_primary: bool|string|int, sort_order: int|string, is_active: bool|string|int
     * } $data
     */
    public function saveProductImage(array $data): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $imageId = $this->decryptId($data['product_image_encrypted_id'] ?? null, 'product_image_encrypted_id');
        $unitId = $this->decryptId($data['product_unit_encrypted_id'] ?? null, 'product_unit_encrypted_id');
        $isPrimary = (bool) $data['is_primary'];
        $isActive = (bool) $data['is_active'];
        if ($isPrimary && ! $isActive) {
            throw ValidationException::withMessages(['is_primary' => 'Une image principale doit être active.']);
        }

        $attributes = [
            'product_unit_id' => $unitId,
            'alt_text' => $data['alt_text'] ?? null,
            'is_primary' => $isPrimary,
            'is_active' => $isActive,
            'sort_order' => $data['sort_order'],
        ];
        $upload = $data['image'] ?? null;
        $path = null;
        if ($upload !== null) {
            $attributes += [
                'disk' => 'public',
                'original_name' => mb_substr($upload->getClientOriginalName(), 0, 255),
                'mime_type' => $upload->getMimeType(),
                'size' => $upload->getSize(),
            ];
            $path = $upload->store(self::ProductImageDirectory, 'public');
            if ($path === false) {
                throw ValidationException::withMessages(['image' => 'L’image du produit n’a pas pu être enregistrée.']);
            }
            $attributes['path'] = $path;
        }

        try {
            $previousFile = $this->categoryRepository->withLockedProduct(
                $productId,
                function (Product $product) use ($imageId, $unitId, $attributes, $path): ?array {
                    $image = $imageId === null ? null : $this->categoryRepository->productImageById($product, $imageId);
                    $this->validateProductAssignmentUnit($product, $unitId, $image?->product_unit_id);

                    $previousFile = $path !== null ? $image?->only(['disk', 'path']) : null;
                    $savedImage = $this->categoryRepository->saveProductImage($product, $image, $attributes);
                    if ($savedImage->is_primary) {
                        $this->categoryRepository->clearOtherPrimaryProductImages($product, $savedImage);
                    }

                    return $previousFile;
                },
            );
        } catch (Throwable $exception) {
            if ($path !== null) {
                $this->deleteGalleryFile('public', $path);
            }
            throw $exception;
        }

        if ($previousFile !== null) {
            $this->deleteGalleryFile($previousFile['disk'], $previousFile['path']);
        }
    }

    public function deleteProductImage(string $productEncryptedId, string $imageEncryptedId): void
    {
        $productId = $this->decryptId($productEncryptedId, 'product_encrypted_id');
        $imageId = $this->decryptId($imageEncryptedId, 'product_image_encrypted_id');
        $image = $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($imageId): ProductImage {
            $image = $this->categoryRepository->productImageById($product, $imageId);
            $this->categoryRepository->deleteProductImage($image);

            return $image;
        });

        $this->deleteGalleryFile($image->disk, $image->path);
    }

    /**
     * @param array{
     *     product_encrypted_id: string, product_barcode_encrypted_id?: string, product_unit_encrypted_id?: ?string,
     *     barcode: string, type?: ?string, is_primary: bool|string|int, is_active: bool|string|int
     * } $data
     */
    public function saveProductBarcode(array $data): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $barcodeId = $this->decryptId($data['product_barcode_encrypted_id'] ?? null, 'product_barcode_encrypted_id');
        $unitId = $this->decryptId($data['product_unit_encrypted_id'] ?? null, 'product_unit_encrypted_id');
        $isPrimary = (bool) $data['is_primary'];
        $isActive = (bool) $data['is_active'];
        if ($isPrimary && ! $isActive) {
            throw ValidationException::withMessages(['is_primary' => 'Un code-barres principal doit être actif.']);
        }

        $attributes = [
            'product_unit_id' => $unitId,
            'barcode' => $data['barcode'],
            'type' => $data['type'] ?? null,
            'is_primary' => $isPrimary,
            'is_active' => $isActive,
        ];

        try {
            $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($barcodeId, $unitId, $attributes): void {
                $barcode = $barcodeId === null ? null : $this->categoryRepository->productBarcodeById($product, $barcodeId);
                $this->validateProductAssignmentUnit($product, $unitId, $barcode?->product_unit_id);

                $savedBarcode = $this->categoryRepository->saveProductBarcode($product, $barcode, $attributes);
                if ($savedBarcode->is_primary) {
                    $this->categoryRepository->clearOtherPrimaryProductBarcodes($product, $savedBarcode);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['barcode' => 'Ce code-barres est déjà enregistré. Les codes-barres archivés restent réservés.']);
        }
    }

    public function updateProductBarcodeArchive(string $productEncryptedId, string $barcodeEncryptedId, bool $archiving): void
    {
        $productId = $this->decryptId($productEncryptedId, 'product_encrypted_id');
        $barcodeId = $this->decryptId($barcodeEncryptedId, 'product_barcode_encrypted_id');

        $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($barcodeId, $archiving): void {
            $barcode = $this->categoryRepository->productBarcodeById($product, $barcodeId, archived: ! $archiving);
            if ($archiving) {
                $this->categoryRepository->archiveProductBarcode($barcode);

                return;
            }

            $restoreAsPrimary = $barcode->is_primary
                && $barcode->is_active
                && ! $this->categoryRepository->hasActivePrimaryProductBarcode($product, $barcode->product_unit_id);

            $this->categoryRepository->restoreProductBarcode($barcode, $restoreAsPrimary);
        });
    }

    /**
     * @param array{
     *     product_encrypted_id: string, product_packaging_encrypted_id?: string, packaging_encrypted_id: string,
     *     quantity_per_packaging?: string|int|float|null, description?: ?string, is_primary: bool|string|int, is_active: bool|string|int
     * } $data
     */
    public function saveProductPackaging(array $data): void
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $associationId = $this->decryptId($data['product_packaging_encrypted_id'] ?? null, 'product_packaging_encrypted_id');
        $packagingId = $this->decryptId($data['packaging_encrypted_id'], 'packaging_encrypted_id');
        $isPrimary = (bool) $data['is_primary'];
        $isActive = (bool) $data['is_active'];
        if ($isPrimary && ! $isActive) {
            throw ValidationException::withMessages(['is_primary' => 'L’association doit être active pour définir l’emballage principal.']);
        }

        $attributes = [
            'packaging_id' => $packagingId,
            'description' => $data['description'] ?? null,
            'is_primary' => $isPrimary,
            'is_active' => $isActive,
        ];
        if (array_key_exists('quantity_per_packaging', $data)) {
            $attributes['quantity_per_packaging'] = $data['quantity_per_packaging'];
        }

        try {
            $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($associationId, $packagingId, $attributes): void {
                $association = $associationId === null ? null : $this->categoryRepository->productPackagingById($product, $associationId);
                if ($association?->packaging_id !== $packagingId && ! $this->categoryRepository->activePackagingExists($packagingId)) {
                    throw ValidationException::withMessages(['packaging_encrypted_id' => 'Cet emballage est indisponible dans le catalogue.']);
                }

                $savedAssociation = $this->categoryRepository->saveProductPackaging($product, $association, $attributes);
                if ($savedAssociation->is_primary) {
                    $this->categoryRepository->clearOtherPrimaryProductPackagings($product, $savedAssociation);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['packaging_encrypted_id' => 'Cet emballage est déjà associé à ce produit.']);
        }
    }

    public function deleteProductPackaging(string $productEncryptedId, string $associationEncryptedId): void
    {
        $productId = $this->decryptId($productEncryptedId, 'product_encrypted_id');
        $associationId = $this->decryptId($associationEncryptedId, 'product_packaging_encrypted_id');

        $this->categoryRepository->withLockedProduct($productId, function (Product $product) use ($associationId): void {
            $association = $this->categoryRepository->productPackagingById($product, $associationId);
            $this->categoryRepository->deleteProductPackaging($association);
        });
    }

    private function validateProductAssignmentUnit(Product $product, ?int $unitId, ?int $previousUnitId): void
    {
        if ($unitId === null || $unitId === $previousUnitId) {
            return;
        }

        try {
            $this->categoryRepository->productUnitById($product, $unitId);
        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages(['product_unit_encrypted_id' => 'Cette unité est indisponible pour ce produit.']);
        }
    }

    private function deleteGalleryFile(string $disk, string $path): void
    {
        if ($disk !== 'public' || ! str_starts_with($path, self::ProductImageDirectory.'/')) {
            return;
        }

        try {
            if (! $this->categoryRepository->publicProductImagePathInUse($path) && ! Storage::disk($disk)->delete($path)) {
                report('Impossible de supprimer le fichier d’une image produit.');
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @param array<string, mixed> $data */
    private function validateProductUnit(?ProductUnit $productUnit, int $unitId, array $data): void
    {
        if ($productUnit?->is_base && ($productUnit->unit_id !== $unitId || (float) $data['conversion_factor'] !== 1.0 || ! $data['is_active'])) {
            throw ValidationException::withMessages([
                'unit_encrypted_id' => 'L’unité de base doit rester active et conserver son unité de mesure et un facteur de 1.',
            ]);
        }

        if ($productUnit?->unit_id !== $unitId && $this->categoryRepository->activeProductUnitById($unitId) === null) {
            throw ValidationException::withMessages(['unit_encrypted_id' => 'L’unité de mesure sélectionnée est indisponible.']);
        }

        if ($data['is_default'] && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_default' => 'L’unité par défaut doit être active.']);
        }
    }

    /**
     * @param  array{category_encrypted_id: string, base_unit_encrypted_id: string}  $data
     * @return array{category_id: int, base_unit_id: int, created_by: int}
     */
    private function newProductAssignment(array $data, int $userId): array
    {
        $categoryId = $this->decryptId($data['category_encrypted_id'], 'category_encrypted_id');
        $category = $this->categoryRepository->categoryById($categoryId);
        if ($category === null || ! $category->is_active) {
            throw ValidationException::withMessages([
                'category_encrypted_id' => 'La catégorie sélectionnée est indisponible.',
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
