<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandManagement\BrandRequest;
use App\Http\Requests\BrandManagement\DeleteBrandRequest;
use App\Http\Requests\BrandManagement\RestoreBrandRequest;
use App\Models\Brand;
use App\Services\BrandManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BrandManagementController extends Controller
{
    public function index(Request $request, BrandManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'slug', 'is_active'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $brands = $service->brands($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($brands->items())->map(fn (Brand $brand): array => $this->brandPayload($brand))->values(),
            'meta' => [
                'current_page' => $brands->currentPage(),
                'last_page' => $brands->lastPage(),
                'total' => $brands->total(),
            ],
            'abilities' => [
                'create' => $actor->can('brands.create'),
                'update' => $actor->can('brands.update'),
                'delete' => $actor->can('brands.delete'),
                'restore' => $actor->can('brands.restore'),
            ],
        ]);
    }

    public function store(BrandRequest $request, BrandManagementService $service): JsonResponse
    {
        $brand = $service->createBrand($request->validated());

        return response()->json([
            'brand' => $this->brandPayload($brand),
            'message' => 'Marque créée.',
        ], 201);
    }

    public function update(BrandRequest $request, BrandManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $brand = $service->updateBrand($data['encrypted_id'], $data);

        return response()->json([
            'brand' => $this->brandPayload($brand),
            'message' => 'Marque mise à jour.',
        ]);
    }

    public function destroy(DeleteBrandRequest $request, BrandManagementService $service): JsonResponse
    {
        $service->deleteBrand($request->validated('encrypted_id'));

        return response()->json(['message' => 'Marque supprimée.']);
    }

    public function restore(RestoreBrandRequest $request, BrandManagementService $service): JsonResponse
    {
        $brand = $service->restoreBrand($request->validated('encrypted_id'));

        return response()->json([
            'brand' => $this->brandPayload($brand),
            'message' => 'Marque restaurée.',
        ]);
    }

    /** @return array<string, mixed> */
    private function brandPayload(Brand $brand): array
    {
        return [
            'encrypted_id' => $brand->encrypted_id,
            'code' => $brand->code,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'description' => $brand->description,
            'logo_url' => $brand->logo ? Storage::disk('public')->url($brand->logo) : null,
            'is_active' => $brand->is_active,
            'deleted_at' => $brand->deleted_at,
        ];
    }
}
