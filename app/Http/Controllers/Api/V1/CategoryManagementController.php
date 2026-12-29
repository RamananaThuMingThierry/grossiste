<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProductPriceType;
use App\Enums\StockAdjustmentType;
use App\Enums\StockInventoryType;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryManagement\CategoryRequest;
use App\Http\Requests\CategoryManagement\DeleteCategoryProductRequest;
use App\Http\Requests\CategoryManagement\DeleteCategoryRequest;
use App\Http\Requests\CategoryManagement\DeleteProductImageRequest;
use App\Http\Requests\CategoryManagement\DeleteProductPackagingRequest;
use App\Http\Requests\CategoryManagement\DeleteProductUnitRequest;
use App\Http\Requests\CategoryManagement\FullStockAdjustmentProductsRequest;
use App\Http\Requests\CategoryManagement\ManageCategoryProductRequest;
use App\Http\Requests\CategoryManagement\ProductCatalogueIndexRequest;
use App\Http\Requests\CategoryManagement\ProductStockCatalogueIndexRequest;
use App\Http\Requests\CategoryManagement\RestoreCategoryRequest;
use App\Http\Requests\CategoryManagement\SaveCategoryProductRequest;
use App\Http\Requests\CategoryManagement\SaveFullStockAdjustmentRequest;
use App\Http\Requests\CategoryManagement\SaveProductBarcodeRequest;
use App\Http\Requests\CategoryManagement\SaveProductImageRequest;
use App\Http\Requests\CategoryManagement\SaveProductPackagingRequest;
use App\Http\Requests\CategoryManagement\SaveProductStockAdjustmentRequest;
use App\Http\Requests\CategoryManagement\SaveProductStockRequest;
use App\Http\Requests\CategoryManagement\SaveProductUnitRequest;
use App\Http\Requests\CategoryManagement\ShowFullStockAdjustmentRequest;
use App\Http\Requests\CategoryManagement\ShowStockInventoryRequest;
use App\Http\Requests\CategoryManagement\StockAdjustmentIndexRequest;
use App\Http\Requests\CategoryManagement\StockInventoryIndexRequest;
use App\Http\Requests\CategoryManagement\StockMovementIndexRequest;
use App\Http\Requests\CategoryManagement\StoreFullStockInventoryRequest;
use App\Http\Requests\CategoryManagement\StoreProductStockInventoryRequest;
use App\Http\Requests\CategoryManagement\UpdateFullStockInventoryRequest;
use App\Http\Requests\CategoryManagement\UpdateProductBarcodeArchiveRequest;
use App\Http\Requests\CategoryManagement\UpdateProductPricesRequest;
use App\Http\Requests\CategoryManagement\UpdateProductStockInventoryRequest;
use App\Models\Category;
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
use App\Models\Warehouse;
use App\Services\CategoryManagementService;
use App\Services\ProductStockAdjustmentService;
use App\Services\ProductStockInventoryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CategoryManagementController extends Controller
{
    public function index(Request $request, CategoryManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'slug', 'sort_order', 'is_active'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $categories = $service->categories($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($categories->items())
                ->map(fn (Category $category): array => $this->categoryPayload($category))
                ->values(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'total' => $categories->total(),
            ],
            'parent_options' => $service->parentOptions(),
            'abilities' => [
                'create' => $actor->can('categories.create'),
                'update' => $actor->can('categories.update'),
                'delete' => $actor->can('categories.delete'),
                'restore' => $actor->can('categories.restore'),
            ],
        ]);
    }

    public function store(CategoryRequest $request, CategoryManagementService $service): JsonResponse
    {
        $category = $service->createCategory($request->validated());

        return response()->json([
            'category' => $this->categoryPayload($category),
            'message' => 'Catégorie créée.',
        ], 201);
    }

    public function products(ProductCatalogueIndexRequest $request, CategoryManagementService $service): JsonResponse
    {
        $products = $service->catalogueProducts($request->safe()->only(['search', 'status', 'date_from', 'date_to']), (int) ($request->validated('per_page') ?? 10));

        return response()->json([
            'data' => array_map($this->catalogueProductPayload(...), $products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
            'summary' => $service->productCatalogueSummary(),
            'abilities' => ['update' => $request->user()->can('categories.update')],
        ]);
    }

    public function productStocksByWarehouse(ProductStockCatalogueIndexRequest $request, CategoryManagementService $service): JsonResponse
    {
        $products = $service->productStockCatalogue(
            $request->safe()->only(['search', 'status', 'date_from', 'date_to', 'warehouse_code', 'category_code']),
            (int) ($request->validated('per_page') ?? 10),
        );

        return response()->json([
            'data' => array_map(fn (Product $product): array => [
                ...$this->catalogueProductPayload($product),
                'base_unit' => $product->baseUnit?->only(['name', 'symbol']),
                'stock_quantity' => $product->stock_quantity,
                'warehouse' => $product->stock_warehouse_code === null ? null : [
                    'code' => $product->stock_warehouse_code,
                    'name' => $product->stock_warehouse_name,
                ],
            ], $products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
            'summary' => $service->productCatalogueSummary(),
            'filter_options' => $service->productStockFilterOptions(),
            'abilities' => ['update' => $request->user()->can('categories.update')],
        ]);
    }

    public function stockMovements(StockMovementIndexRequest $request, CategoryManagementService $service): JsonResponse
    {
        ['movements' => $movements, 'filter_options' => $filterOptions] = $service->stockMovements(
            $request->safe()->except(['page', 'per_page']),
            (int) ($request->validated('per_page') ?? 10),
        );

        return response()->json([
            'data' => array_map(function (StockMovement $movement): array {
                $product = $movement->stock?->product;

                return [
                    ...$this->stockMovementSummary($movement),
                    'product' => $product ? [
                        ...$product->only(['code', 'name']),
                        'encrypted_id' => $product->trashed() ? null : $product->encrypted_id,
                    ] : null,
                    'created_by' => $movement->createdBy?->name,
                ];
            }, $movements->items()),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'total' => $movements->total(),
            ],
            'filter_options' => $filterOptions,
        ]);
    }

    public function stockInventories(StockInventoryIndexRequest $request, CategoryManagementService $service): JsonResponse
    {
        ['inventories' => $inventories, 'filter_options' => $filterOptions] = $service->stockInventories(
            $request->safe()->except(['page', 'per_page']),
            (int) ($request->validated('per_page') ?? 10),
        );

        return response()->json([
            'data' => array_map($this->stockInventorySummary(...), $inventories->items()),
            'meta' => [
                'current_page' => $inventories->currentPage(),
                'last_page' => $inventories->lastPage(),
                'total' => $inventories->total(),
            ],
            'filter_options' => $filterOptions,
            'creation_warehouses' => $service->productWarehouseOptions(),
        ]);
    }

    public function fullStockAdjustments(StockAdjustmentIndexRequest $request, ProductStockAdjustmentService $service): JsonResponse
    {
        $result = $service->fullAdjustmentsIndex($request->safe()->except(['page', 'per_page']), (int) ($request->validated('per_page') ?? 10));
        $adjustments = $result['adjustments'];

        return response()->json([
            'data' => $adjustments->getCollection()->map(fn (StockAdjustment $adjustment): array => $this->fullStockAdjustmentSummary($adjustment))->all(),
            'meta' => ['current_page' => $adjustments->currentPage(), 'last_page' => $adjustments->lastPage(), 'total' => $adjustments->total()],
            'filter_options' => ['warehouses' => $result['warehouses']->map(fn (Warehouse $warehouse): array => $warehouse->only(['code', 'name']))->all()],
            'creation_warehouses' => $result['warehouses']->map(fn (Warehouse $warehouse): array => [...$warehouse->only(['code', 'name']), 'encrypted_id' => $warehouse->encrypted_id])->all(),
        ]);
    }

    public function showFullStockAdjustment(ShowFullStockAdjustmentRequest $request, ProductStockAdjustmentService $service): JsonResponse
    {
        return response()->json(['adjustment' => $this->fullStockAdjustmentPayload($service->fullAdjustmentDetails($request->validated('adjustment_encrypted_id')))]);
    }

    public function fullStockAdjustmentProducts(FullStockAdjustmentProductsRequest $request, ProductStockAdjustmentService $service): JsonResponse
    {
        $products = $service->fullAdjustmentProducts($request->validated('warehouse_encrypted_id'));

        return response()->json(['products' => $products->map(fn (Product $product): array => [
            'product_encrypted_id' => $product->encrypted_id,
            ...$product->only(['code', 'name']),
            'base_unit' => $product->baseUnit?->name,
            'quantity_before' => $product->stocks->first()?->quantity ?? '0.000000',
        ])->all()]);
    }

    public function saveFullStockAdjustment(SaveFullStockAdjustmentRequest $request, ProductStockAdjustmentService $service): JsonResponse
    {
        $data = $request->validated();
        if ($request->isMethod('POST')) {
            $adjustment = $service->createFull($data, $request->user()->id);

            return response()->json(['adjustment' => $this->fullStockAdjustmentPayload($adjustment), 'message' => 'Ajustement groupé créé.'], 201);
        }

        $adjustment = $service->updateFull($data, $request->user()->id);
        $message = match ($data['action']) {
            'edit' => 'Brouillon enregistré.', 'submit' => 'Ajustement soumis à validation.',
            'reopen' => 'Ajustement remis en brouillon.', 'validate' => 'Ajustement validé et stock mis à jour.',
            'cancel' => 'Ajustement annulé.',
        };

        return response()->json(['adjustment' => $this->fullStockAdjustmentPayload($adjustment), 'message' => $message]);
    }

    public function showStockInventory(ShowStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $inventory = $service->inventoryDetails($request->validated('inventory_encrypted_id'));
        $entry = null;

        if ($inventory->type !== StockInventoryType::FULL->value && $inventory->items->count() === 1) {
            $item = $inventory->items->sole()->setRelation('inventory', $inventory);
            $product = $item->product;
            $entry = [
                ...$this->stockInventoryPayload($item),
                'product' => [
                    ...$product->only(['code', 'name', 'track_stock']),
                    'encrypted_id' => $product->trashed() ? null : $product->encrypted_id,
                    'base_unit' => $product->baseUnit?->name,
                ],
            ];
        }

        return response()->json(['inventory' => $this->stockInventoryDetailsPayload($inventory), 'entry' => $entry]);
    }

    public function showFullStockInventory(ShowStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $inventory = $service->inventoryDetails($request->validated('inventory_encrypted_id'), StockInventoryType::FULL);

        return response()->json(['inventory' => $this->stockInventoryDetailsPayload($inventory)]);
    }

    public function storeFullStockInventory(StoreFullStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $inventory = $service->createFull($request->validated(), $request->user()->id);

        return response()->json(['inventory' => $this->stockInventoryDetailsPayload($inventory), 'message' => 'Inventaire démarré.'], 201);
    }

    public function updateFullStockInventory(UpdateFullStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $data = $request->validated();
        $inventory = $service->updateFull($data, $request->user()->id);

        return response()->json([
            'inventory' => $this->stockInventoryDetailsPayload($inventory),
            'message' => $this->inventoryActionMessage($data['action']),
        ]);
    }

    public function storeProduct(SaveCategoryProductRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProduct($request->validated(), $request->user()->id);

        return response()->json(['message' => 'Produit créé.'], 201);
    }

    public function manageProduct(ManageCategoryProductRequest $request, CategoryManagementService $service): JsonResponse
    {
        $product = $service->managedProduct($request->validated('product_encrypted_id'));
        $tab = $request->validated('tab', 'prices');
        $entries = $service->managedProductEntries(
            $product,
            $tab,
            (int) $request->validated('page', 1),
            (bool) $request->validated('archived', false),
            $request->safe()->only(['warehouse_code', 'status', 'date_from', 'date_to', 'search', 'unit_code', 'user_encrypted_id', 'stock_encrypted_id', 'per_page']),
        );
        $canDelete = $request->user()->can('categories.delete');
        $productPayload = $this->productPayload($product, true);
        $entryPayload = $tab === 'barcodes'
            ? fn (ProductBarcode $barcode): array => $this->productBarcodePayload($barcode, $productPayload['image_url'])
            : $this->productManagementEntry(...);

        return response()->json([
            'product' => [
                ...$productPayload,
                'category' => $product->category?->only(['encrypted_id', 'name']),
                'available_stock' => $product->available_stock ?? ($product->track_stock ? '0.000000' : null),
                'base_barcode' => $product->baseProductUnit?->preferredBarcode?->only(['barcode', 'type']),
            ],
            'currency' => $service->productCurrency(),
            'entries' => $entries === null ? [] : array_map($entryPayload, $entries->items()),
            'pagination' => $entries === null ? null : [
                'page' => $entries->currentPage(),
                'has_more' => $entries->hasMorePages(),
                ...($entries instanceof LengthAwarePaginator ? [
                    'last_page' => $entries->lastPage(),
                    'per_page' => $entries->perPage(),
                    'total' => $entries->total(),
                ] : []),
            ],
            ...match ($tab) {
                'prices' => [
                    'price_unit_options' => $service->productPriceUnitOptions($product),
                    'price_warehouse_options' => $service->productWarehouseOptions(),
                    'price_filter_warehouse_options' => $service->productPriceFilterWarehouseOptions($product),
                ],
                'price-history' => $service->productPriceHistoryFilterOptions($product, $request->validated('user_encrypted_id')),
                'stock' => ['stock_warehouse_options' => $service->productStockWarehouseOptions($product)],
                'inventories' => ['inventory_warehouse_options' => $product->track_stock ? $service->productWarehouseOptions() : []],
                'adjustments' => [
                    'adjustment_warehouse_options' => $service->productAdjustmentWarehouseOptions($product),
                    'adjustment_type_options' => array_map(fn (StockAdjustmentType $type): array => ['value' => $type->value, 'label' => $type->label()], StockAdjustmentType::manual()),
                ],
                'units' => [
                    'product_unit_options' => $service->productUnitOptions(),
                    'abilities' => ['delete' => $canDelete],
                ],
                'images' => [
                    'image_unit_options' => $service->productAssignmentUnitOptions($product),
                    'abilities' => ['delete' => $canDelete],
                ],
                'barcodes' => [
                    'barcode_unit_options' => $service->productAssignmentUnitOptions($product),
                    'abilities' => [
                        'delete' => $canDelete,
                        'restore' => $request->user()->can('categories.restore'),
                    ],
                ],
                'packagings' => [
                    'packaging_options' => $service->availableProductPackagingOptions($product),
                    'abilities' => ['delete' => $canDelete],
                ],
                default => [],
            },
        ]);
    }

    public function updateProduct(SaveCategoryProductRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProduct($request->validated(), $request->user()->id);

        return response()->json(['message' => 'Produit modifié.']);
    }

    public function updateProductPrices(UpdateProductPricesRequest $request, CategoryManagementService $service): JsonResponse
    {
        $creating = $request->isMethod('POST');
        $service->updateProductPrices($request->validated(), $request->user()->id, $creating);

        return response()->json(['message' => $creating ? 'Tarif ajouté.' : 'Prix enregistrés.'], $creating ? 201 : 200);
    }

    public function saveProductUnit(SaveProductUnitRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductUnit($request->validated());

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Unité ajoutée.'], 201)
            : response()->json(['message' => 'Unité modifiée.']);
    }

    public function saveProductStock(SaveProductStockRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductStock($request->validated(), $request->user()->id);

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Stock initialisé.'], 201)
            : response()->json(['message' => 'Stock mis à jour.']);
    }

    public function storeProductStockInventory(StoreProductStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $item = $service->create($request->validated(), $request->user()->id);

        return response()->json(['inventory' => $this->stockInventoryPayload($item), 'message' => 'Inventaire créé.'], 201);
    }

    public function saveProductStockAdjustment(SaveProductStockAdjustmentRequest $request, ProductStockAdjustmentService $service): JsonResponse
    {
        $data = $request->validated();
        $actorId = $request->user()->id;

        if ($request->isMethod('POST')) {
            $item = $service->create($data, $actorId);

            return response()->json(['adjustment' => $this->stockAdjustmentPayload($item), 'message' => 'Ajustement créé.'], 201);
        }

        $item = $service->update($data, $actorId);
        $message = match ($data['action']) {
            'edit' => 'Brouillon enregistré.',
            'submit' => 'Ajustement soumis à validation.',
            'reopen' => 'Ajustement remis en brouillon.',
            'validate' => 'Ajustement validé et stock mis à jour.',
            'cancel' => 'Ajustement annulé.',
        };

        return response()->json(['adjustment' => $this->stockAdjustmentPayload($item), 'message' => $message]);
    }

    public function updateProductStockInventory(UpdateProductStockInventoryRequest $request, ProductStockInventoryService $service): JsonResponse
    {
        $data = $request->validated();
        $item = $service->update($data, $request->user()->id);

        return response()->json(['inventory' => $this->stockInventoryPayload($item), 'message' => $this->inventoryActionMessage($data['action'])]);
    }

    private function inventoryActionMessage(string $action): string
    {
        return match ($action) {
            'start' => 'Inventaire démarré.',
            'count' => 'Comptage enregistré.',
            'submit' => 'Inventaire soumis à validation.',
            'validate' => 'Inventaire validé et stock mis à jour.',
            'recount' => 'Comptage repris.',
            'cancel' => 'Inventaire annulé.',
        };

    }

    public function destroyProductUnit(DeleteProductUnitRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->deleteProductUnit(
            $request->validated('product_encrypted_id'),
            $request->validated('product_unit_encrypted_id'),
        );

        return response()->json(['message' => 'Unité supprimée.']);
    }

    public function saveProductImage(SaveProductImageRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductImage($request->validated());

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Image ajoutée.'], 201)
            : response()->json(['message' => 'Image modifiée.']);
    }

    public function destroyProductImage(DeleteProductImageRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->deleteProductImage(
            $request->validated('product_encrypted_id'),
            $request->validated('product_image_encrypted_id'),
        );

        return response()->json(['message' => 'Image supprimée.']);
    }

    public function saveProductBarcode(SaveProductBarcodeRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductBarcode($request->validated());

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Code-barres ajouté.'], 201)
            : response()->json(['message' => 'Code-barres modifié.']);
    }

    public function updateProductBarcodeArchive(UpdateProductBarcodeArchiveRequest $request, CategoryManagementService $service): JsonResponse
    {
        $archiving = $request->isMethod('DELETE');
        $service->updateProductBarcodeArchive(
            $request->validated('product_encrypted_id'),
            $request->validated('product_barcode_encrypted_id'),
            $archiving,
        );

        return response()->json(['message' => $archiving ? 'Code-barres archivé.' : 'Code-barres restauré.']);
    }

    public function saveProductPackaging(SaveProductPackagingRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductPackaging($request->validated());

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Emballage associé.'], 201)
            : response()->json(['message' => 'Association modifiée.']);
    }

    public function destroyProductPackaging(DeleteProductPackagingRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->deleteProductPackaging(
            $request->validated('product_encrypted_id'),
            $request->validated('product_packaging_encrypted_id'),
        );

        return response()->json(['message' => 'Emballage retiré du produit.']);
    }

    public function destroyProduct(DeleteCategoryProductRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->deleteProduct($request->validated('product_encrypted_id'));

        return response()->json(['message' => 'Produit supprimé.']);
    }

    public function update(CategoryRequest $request, CategoryManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $category = $service->updateCategory($data['encrypted_id'], $data);

        return response()->json([
            'category' => $this->categoryPayload($category),
            'message' => 'Catégorie mise à jour.',
        ]);
    }

    public function destroy(DeleteCategoryRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->deleteCategory($request->validated('encrypted_id'));

        return response()->json(['message' => 'Catégorie supprimée.']);
    }

    public function restore(RestoreCategoryRequest $request, CategoryManagementService $service): JsonResponse
    {
        $category = $service->restoreCategory($request->validated('encrypted_id'));

        return response()->json([
            'category' => $this->categoryPayload($category),
            'message' => 'Catégorie restaurée.',
        ]);
    }

    public function details(Request $request, CategoryManagementService $service): JsonResponse
    {
        $validated = $request->validate([
            'encrypted_id' => ['required', 'string', 'max:500'],
        ]);
        $category = $service->categoryDetails($validated['encrypted_id']);
        $canUpdate = $request->user()->can('categories.update');
        $categoryTree = $this->categoryTreePayload($category, $canUpdate);
        $children = $categoryTree['children'];
        $directProducts = $categoryTree['products'];
        unset($categoryTree['children'], $categoryTree['products']);

        return response()->json([
            'category' => [
                ...$categoryTree,
                'direct_products_count' => count($directProducts),
                'direct_products' => $directProducts,
            ],
            'children' => $children,
            'parent_options' => $service->parentOptions(),
            'product_unit_options' => $canUpdate ? $service->productUnitOptions() : [],
            'product_brand_options' => $canUpdate ? $service->productBrandOptions() : [],
            'price_warehouse_options' => $canUpdate ? $service->productWarehouseOptions() : [],
            'product_currency' => $service->productCurrency(),
            'abilities' => [
                'create' => $request->user()->can('categories.create'),
                'update' => $canUpdate,
                'delete' => $request->user()->can('categories.delete'),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function categoryPayload(Category $category): array
    {
        return [
            'encrypted_id' => $category->encrypted_id,
            'parent_encrypted_id' => $category->parent?->encrypted_id,
            'parent_name' => $category->parent?->name,
            'parent_code' => $category->parent?->code,
            'code' => $category->code,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'image_url' => $category->image ? Storage::disk('public')->url($category->image) : null,
            'sort_order' => $category->sort_order,
            'children_count' => $category->children_count ?? 0,
            'children' => $category->relationLoaded('children')
                ? $category->children->map(fn (Category $child): array => [
                    'encrypted_id' => $child->encrypted_id,
                    'parent_code' => $category->code,
                    'code' => $child->code,
                    'name' => $child->name,
                    'image_url' => $child->image ? Storage::disk('public')->url($child->image) : null,
                ])->values()
                : [],
            'products_count' => 0,
            'direct_products_count' => 0,
            'is_active' => $category->is_active,
            'deleted_at' => $category->deleted_at,
        ];
    }

    /** @return array<string, mixed> */
    private function categoryTreePayload(Category $category, bool $canUpdate): array
    {
        $children = $category->children
            ->map(fn (Category $child): array => $this->categoryTreePayload($child, $canUpdate))
            ->values()
            ->all();
        $products = $category->products
            ->map(fn (Product $product): array => $this->productPayload($product, $canUpdate))
            ->values()
            ->all();

        return [
            ...$this->categoryPayload($category),
            'products_count' => count($products) + array_sum(array_column($children, 'products_count')),
            'direct_products_count' => count($products),
            'products' => $products,
            'children' => $children,
        ];
    }

    /** @return array<string, mixed> */
    private function productPayload(Product $product, bool $canUpdate): array
    {
        $price = $product->baseProductUnit?->price;
        $primaryImage = $product->primaryImage;
        $fallbackImageUrl = $product->image ? Storage::disk('public')->url($product->image) : null;

        return [
            'encrypted_id' => $product->encrypted_id,
            'code' => $product->code,
            'name' => $product->name,
            'image_url' => $primaryImage ? Storage::disk($primaryImage->disk)->url($primaryImage->path) : $fallbackImageUrl,
            'base_unit' => $product->baseUnit?->name,
            'is_active' => $product->is_active,
            'reference_price' => $price?->reference_price,
            'currency' => $price?->currency,
            ...($canUpdate ? [
                'fallback_image_url' => $fallbackImageUrl,
                'has_gallery_primary_image' => $primaryImage !== null,
                'slug' => $product->slug,
                'description' => $product->description,
                'reference' => $product->reference,
                'brand' => $product->brand?->only(['code', 'name']),
                'track_stock' => $product->track_stock,
                'purchase_price' => $price?->purchase_price,
            ] : []),
        ];
    }

    /** @return array<string, mixed> */
    private function productUnitPayload(ProductUnit $unit): array
    {
        return [
            ...$unit->only([
                'id', 'encrypted_id', 'code', 'name', 'conversion_factor', 'description',
                'is_base', 'is_default', 'is_active', 'sort_order',
            ]),
            'unit' => $unit->unit?->only(['encrypted_id', 'code', 'name', 'symbol']),
            'image' => $this->previewImagePayload($unit->previewImage),
        ];
    }

    /** @return array<string, mixed> */
    private function productBarcodePayload(ProductBarcode $barcode, ?string $productImageUrl): array
    {
        return [
            ...$barcode->only(['id', 'encrypted_id', 'barcode', 'type', 'is_primary', 'is_active', 'deleted_at']),
            'created_at' => $barcode->created_at?->toIso8601String(),
            'product_unit' => $barcode->productUnit?->only(['encrypted_id', 'code', 'name']),
            'image' => $barcode->product_unit_id === null
                ? $this->previewImagePayload(null, $productImageUrl)
                : $this->previewImagePayload($barcode->productUnit?->previewImage),
        ];
    }

    /** @return array<string, mixed> */
    private function catalogueProductPayload(Product $product): array
    {
        $productImageUrl = $product->primaryImage
            ? Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path)
            : ($product->image ? Storage::disk('public')->url($product->image) : null);

        return [
            ...$product->only(['encrypted_id', 'code', 'name', 'is_active']),
            'reference_price' => $product->baseProductUnit?->price?->reference_price,
            'currency' => $product->baseProductUnit?->price?->currency,
            'created_at' => $product->created_at?->toDateString(),
            'units' => $product->productUnits
                ->where('is_active', true)
                ->map(fn (ProductUnit $unit): array => [
                    'encrypted_id' => $unit->encrypted_id,
                    'name' => $unit->name ?: $unit->unit?->name,
                    'symbol' => $unit->unit?->symbol,
                    'conversion_factor' => $unit->conversion_factor,
                    'price' => $unit->price?->reference_price,
                    'currency' => $unit->price?->currency,
                    'image' => $this->previewImagePayload($unit->previewImage, $productImageUrl),
                    'is_base' => $unit->is_base,
                    'is_default' => $unit->is_default,
                ])
                ->values(),
            'packagings' => $product->productPackagings
                ->filter(fn (ProductPackaging $association): bool => $association->is_active
                    && $association->packaging !== null
                    && $association->packaging->is_active
                    && ! $association->packaging->trashed())
                ->map(fn (ProductPackaging $association): array => [
                    'encrypted_id' => $association->encrypted_id,
                    'name' => $association->packaging->name,
                    'image_url' => $association->packaging->image
                        ? Storage::disk('public')->url($association->packaging->image)
                        : null,
                    'quantity_per_packaging' => $association->quantity_per_packaging,
                    'is_deposit_required' => $association->packaging->is_deposit_required,
                    'deposit_amount' => $association->packaging->deposit_amount,
                ])
                ->values(),
            'category' => $product->category ? [
                ...$product->category->only(['encrypted_id', 'name']),
                'code' => $product->category->code,
                'parent_encrypted_id' => $product->category->parent?->encrypted_id,
                'parent_name' => $product->category->parent?->name,
                'parent_code' => $product->category->parent?->code,
            ] : null,
            'image' => $this->previewImagePayload($product->primaryImage, $productImageUrl),
        ];
    }

    /** @return array{url: string, alt_text: ?string}|null */
    private function previewImagePayload(?ProductImage $image, ?string $fallbackUrl = null): ?array
    {
        $url = $image ? Storage::disk($image->disk)->url($image->path) : $fallbackUrl;

        return $url !== null ? ['url' => $url, 'alt_text' => $image?->alt_text] : null;
    }

    /** @return array<string, mixed> */
    private function productPackagingPayload(ProductPackaging $association): array
    {
        $packaging = $association->packaging;

        return [
            ...$association->only(['id', 'encrypted_id', 'description', 'quantity_per_packaging', 'is_primary', 'is_active']),
            'packaging' => $packaging ? [
                ...$packaging->only(['encrypted_id', 'code', 'name', 'is_reusable', 'is_deposit_required', 'deposit_amount']),
                'image_url' => $packaging->image ? Storage::disk('public')->url($packaging->image) : null,
                'packaging_type_name' => $packaging->packagingType?->name,
                'is_available' => $packaging->is_active && ! $packaging->trashed(),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function stockMovementSummary(StockMovement $movement): array
    {
        return [
            ...$movement->only(['reference', 'type', 'quantity_delta']),
            'type_label' => StockMovementType::tryFrom($movement->type)?->label() ?? $movement->type,
            'warehouse' => $movement->stock?->warehouse?->only(['code', 'name']),
            'occurred_at' => $movement->occurred_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function productManagementEntry(ProductImage|ProductPackaging|ProductPrice|ProductUnit|Stock|StockAdjustmentItem|StockInventoryItem|StockMovement|ProductPriceHistory $entry): array
    {
        return match (true) {
            $entry instanceof ProductImage => [
                ...$entry->only(['id', 'encrypted_id', 'original_name', 'alt_text', 'is_primary', 'is_active', 'sort_order']),
                'image_url' => Storage::disk($entry->disk)->url($entry->path),
                'product_unit' => $entry->productUnit?->only(['encrypted_id', 'code', 'name']),
            ],
            $entry instanceof ProductUnit => $this->productUnitPayload($entry),
            $entry instanceof ProductPackaging => $this->productPackagingPayload($entry),
            $entry instanceof ProductPrice => [
                ...$entry->only(['id', 'encrypted_id', 'purchase_price', 'reference_price', 'currency', 'is_active']),
                'effective_at' => $entry->effective_at?->toIso8601String(),
                'product_unit' => $entry->productUnit?->only(['code', 'name']),
                'warehouse' => $entry->warehouse?->only(['code', 'name']),
            ],
            $entry instanceof Stock => [
                ...$entry->only(['id', 'encrypted_id', 'quantity', 'damaged_quantity', 'minimum_quantity', 'maximum_quantity']),
                'warehouse' => $entry->warehouse?->only(['code', 'name']),
                'warehouse_available' => $entry->warehouse?->is_active && ! $entry->warehouse->trashed(),
                'version' => $entry->version(),
                'last_movement_at' => $entry->last_movement_at?->toIso8601String(),
                'last_counted_at' => $entry->last_counted_at?->toIso8601String(),
            ],
            $entry instanceof StockMovement => [
                ...$this->stockMovementSummary($entry),
                ...$entry->only(['id', 'quantity_before', 'quantity_after', 'reason', 'notes']),
            ],
            $entry instanceof StockInventoryItem => $this->stockInventoryPayload($entry),
            $entry instanceof StockAdjustmentItem => $this->stockAdjustmentPayload($entry),
            default => [
                'id' => $entry->id,
                'price_type' => ProductPriceType::tryFrom($entry->price_type)?->label() ?? $entry->price_type,
                'old_price' => $entry->old_price,
                'new_price' => $entry->new_price,
                'currency' => $entry->currency,
                'reason' => $entry->reason,
                'product_unit' => $entry->price?->productUnit?->only(['code', 'name']),
                'warehouse' => $entry->price?->warehouse?->only(['code', 'name']),
                'changed_by' => $entry->changedBy?->name,
                'effective_at' => $entry->effective_at?->toIso8601String(),
            ],
        };
    }

    /** @return array<string, mixed> */
    private function stockInventorySummary(StockInventory $inventory): array
    {
        $warehouse = $inventory->warehouse;

        return [
            ...$inventory->only(['reference', 'name', 'type']),
            'inventory_encrypted_id' => $inventory->encrypted_id,
            'inventory_date' => $inventory->inventory_date->toDateString(),
            'status' => $inventory->status->value,
            'status_label' => $inventory->status->label(),
            'warehouse' => $warehouse?->only(['code', 'name']),
            'warehouse_available' => $warehouse?->is_active && ! $warehouse->trashed(),
        ];
    }

    /** @return array<string, mixed> */
    private function stockInventoryPayload(StockInventoryItem $item): array
    {
        $inventory = $item->inventory;
        $itemsCount = $inventory->relationLoaded('items') ? $inventory->items->count() : (int) $inventory->items_count;

        return [
            ...$item->only(['id', 'expected_quantity', 'expected_damaged_quantity', 'counted_quantity', 'damaged_quantity']),
            ...$this->stockInventorySummary($inventory),
            ...$inventory->only(['notes', 'cancellation_reason']),
            'single_product' => $itemsCount === 1,
            'variance' => $item->variance(),
            'damaged_variance' => $item->damagedVariance(),
            'count_notes' => $item->notes,
            'counted_at' => $item->counted_at?->toIso8601String(),
            'validated_at' => $inventory->validated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function stockInventoryDetailsPayload(StockInventory $inventory): array
    {
        return [
            ...$this->stockInventorySummary($inventory),
            ...$inventory->only(['notes', 'cancellation_reason']),
            'items' => $inventory->items->map(fn (StockInventoryItem $item): array => [
                ...$item->only(['id', 'expected_quantity', 'expected_damaged_quantity', 'counted_quantity', 'damaged_quantity', 'notes']),
                'product' => [...$item->product->only(['name', 'code']), 'base_unit' => $item->product->baseUnit?->name],
                'variance' => $item->variance(),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function stockAdjustmentPayload(StockAdjustmentItem $item): array
    {
        $adjustment = $item->adjustment;
        $warehouse = $adjustment->warehouse;

        return [
            ...$item->only(['id', 'quantity_before', 'quantity_after', 'unit_cost']),
            ...$adjustment->only(['reference', 'reason', 'notes', 'cancellation_reason']),
            'adjustment_encrypted_id' => $adjustment->encrypted_id,
            'adjustment_date' => $adjustment->adjustment_date->toDateString(),
            'type' => $adjustment->type->value,
            'type_label' => $adjustment->type->label(),
            'status' => $adjustment->status->value,
            'status_label' => $adjustment->status->label(),
            'warehouse' => $warehouse?->only(['code', 'name']),
            'warehouse_available' => $warehouse?->is_active && ! $warehouse->trashed(),
            'can_manage' => $adjustment->canBeManagedFromProduct(),
            'inventory_reference' => $adjustment->inventory?->reference,
            'variance' => (string) $item->variance(),
            'validated_at' => $adjustment->validated_at?->toIso8601String(),
            'item_reason' => $item->reason,
            'item_notes' => $item->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function fullStockAdjustmentSummary(StockAdjustment $adjustment): array
    {
        return [
            ...$adjustment->only(['reference', 'reason', 'notes', 'cancellation_reason']),
            'adjustment_encrypted_id' => $adjustment->encrypted_id,
            'adjustment_date' => $adjustment->adjustment_date->toDateString(),
            'type' => $adjustment->type->value,
            'type_label' => $adjustment->type->label(),
            'status' => $adjustment->status->value,
            'status_label' => $adjustment->status->label(),
            'warehouse' => $adjustment->warehouse?->only(['code', 'name']),
            'warehouse_available' => $adjustment->warehouse?->is_active && ! $adjustment->warehouse?->trashed(),
            'items_count' => (int) $adjustment->items_count,
            'can_manage' => true,
            'validated_at' => $adjustment->validated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function fullStockAdjustmentPayload(StockAdjustment $adjustment): array
    {
        return [
            ...$this->fullStockAdjustmentSummary($adjustment),
            'items' => $adjustment->items->map(fn (StockAdjustmentItem $item): array => [
                ...$item->only(['id', 'quantity_before', 'quantity_after', 'unit_cost']),
                'variance' => (string) $item->variance(),
                'product' => [...$item->product->only(['code', 'name']), 'track_stock' => $item->product->track_stock,
                    'base_unit' => $item->product->baseUnit?->name, 'available' => ! $item->product->trashed()],
            ])->all(),
        ];
    }
}
