<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryManagement\CategoryRequest;
use App\Http\Requests\CategoryManagement\DeleteCategoryRequest;
use App\Http\Requests\CategoryManagement\RestoreCategoryRequest;
use App\Models\Category;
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

        return response()->json([
            'category' => [
                ...$this->categoryPayload($category),
                'children_count' => $category->children_count,
                'products_count' => 0,
                'direct_products_count' => 0,
            ],
            'children' => $category->children
                ->map(fn (Category $child): array => $this->categoryTreePayload($child))
                ->values(),
            'parent_options' => $service->parentOptions(),
            'abilities' => [
                'create' => $request->user()->can('categories.create'),
                'update' => $request->user()->can('categories.update'),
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
    private function categoryTreePayload(Category $category): array
    {
        return [
            ...$this->categoryPayload($category),
            'children' => $category->children
                ->map(fn (Category $child): array => $this->categoryTreePayload($child))
                ->values(),
        ];
    }
}
