<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProductPriceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryManagement\CategoryRequest;
use App\Http\Requests\CategoryManagement\DeleteCategoryProductRequest;
use App\Http\Requests\CategoryManagement\DeleteCategoryRequest;
use App\Http\Requests\CategoryManagement\DeleteProductImageRequest;
use App\Http\Requests\CategoryManagement\DeleteProductPackagingRequest;
use App\Http\Requests\CategoryManagement\DeleteProductUnitRequest;
use App\Http\Requests\CategoryManagement\ManageCategoryProductRequest;
use App\Http\Requests\CategoryManagement\RestoreCategoryRequest;
use App\Http\Requests\CategoryManagement\SaveCategoryProductRequest;
use App\Http\Requests\CategoryManagement\SaveProductBarcodeRequest;
use App\Http\Requests\CategoryManagement\SaveProductImageRequest;
use App\Http\Requests\CategoryManagement\SaveProductPackagingRequest;
use App\Http\Requests\CategoryManagement\SaveProductUnitRequest;
use App\Http\Requests\CategoryManagement\UpdateProductBarcodeArchiveRequest;
use App\Http\Requests\CategoryManagement\UpdateProductPricesRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductImage;
use App\Models\ProductPackaging;
use App\Models\ProductPriceHistory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Services\CategoryManagementService;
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
            ],
            'currency' => $service->productCurrency(),
            'entries' => $entries === null ? [] : array_map($entryPayload, $entries->items()),
            'pagination' => $entries === null ? null : [
                'page' => $entries->currentPage(),
                'has_more' => $entries->hasMorePages(),
            ],
            ...match ($tab) {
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
        $service->updateProductPrices($request->validated(), $request->user()->id);

        return response()->json(['message' => 'Prix enregistrés.']);
    }

    public function saveProductUnit(SaveProductUnitRequest $request, CategoryManagementService $service): JsonResponse
    {
        $service->saveProductUnit($request->validated());

        return $request->isMethod('POST')
            ? response()->json(['message' => 'Unité ajoutée.'], 201)
            : response()->json(['message' => 'Unité modifiée.']);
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
            'code' => $category->code,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'image_url' => $category->image ? Storage::disk('public')->url($category->image) : null,
            'sort_order' => $category->sort_order,
            'children_count' => $category->children_count ?? 0,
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
    private function productManagementEntry(ProductImage|ProductPackaging|ProductUnit|Stock|StockMovement|ProductPriceHistory $entry): array
    {
        return match (true) {
            $entry instanceof ProductImage => [
                ...$entry->only(['id', 'encrypted_id', 'original_name', 'alt_text', 'is_primary', 'is_active', 'sort_order']),
                'image_url' => Storage::disk($entry->disk)->url($entry->path),
                'product_unit' => $entry->productUnit?->only(['encrypted_id', 'code', 'name']),
            ],
            $entry instanceof ProductUnit => $this->productUnitPayload($entry),
            $entry instanceof ProductPackaging => $this->productPackagingPayload($entry),
            $entry instanceof Stock => [
                'id' => $entry->id,
                'warehouse' => $entry->warehouse?->only(['code', 'name']),
                'quantity' => $entry->quantity,
                'damaged_quantity' => $entry->damaged_quantity,
                'minimum_quantity' => $entry->minimum_quantity,
                'maximum_quantity' => $entry->maximum_quantity,
                'last_counted_at' => $entry->last_counted_at?->toIso8601String(),
            ],
            $entry instanceof StockMovement => [
                'id' => $entry->id,
                'reference' => $entry->reference,
                'warehouse' => $entry->stock?->warehouse?->only(['code', 'name']),
                'type' => $entry->type,
                'quantity_delta' => $entry->quantity_delta,
                'quantity_before' => $entry->quantity_before,
                'quantity_after' => $entry->quantity_after,
                'occurred_at' => $entry->occurred_at?->toIso8601String(),
            ],
            default => [
                'id' => $entry->id,
                'price_type' => ProductPriceType::tryFrom($entry->price_type)?->label() ?? $entry->price_type,
                'old_price' => $entry->old_price,
                'new_price' => $entry->new_price,
                'currency' => $entry->currency,
                'reason' => $entry->reason,
                'changed_by' => $entry->changedBy?->name,
                'effective_at' => $entry->effective_at?->toIso8601String(),
            ],
        };
    }
}
