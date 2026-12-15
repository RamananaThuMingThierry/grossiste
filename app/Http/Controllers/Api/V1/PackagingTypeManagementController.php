<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingTypeManagement\DeletePackagingTypeRequest;
use App\Http\Requests\PackagingTypeManagement\PackagingTypeRequest;
use App\Http\Requests\PackagingTypeManagement\RestorePackagingTypeRequest;
use App\Models\PackagingType;
use App\Services\PackagingTypeManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PackagingTypeManagementController extends Controller
{
    public function index(Request $request, PackagingTypeManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'reusable' => ['nullable', Rule::in(['yes', 'no'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'is_reusable', 'is_active'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $packagingTypes = $service->packagingTypes($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($packagingTypes->items())
                ->map(fn (PackagingType $packagingType): array => $this->packagingTypePayload($packagingType))
                ->values(),
            'meta' => [
                'current_page' => $packagingTypes->currentPage(),
                'last_page' => $packagingTypes->lastPage(),
                'total' => $packagingTypes->total(),
            ],
            'abilities' => [
                'create' => $actor->can('packaging_types.create'),
                'update' => $actor->can('packaging_types.update'),
                'delete' => $actor->can('packaging_types.delete'),
                'restore' => $actor->can('packaging_types.restore'),
            ],
        ]);
    }

    public function store(PackagingTypeRequest $request, PackagingTypeManagementService $service): JsonResponse
    {
        $packagingType = $service->createPackagingType($request->validated());

        return response()->json([
            'packaging_type' => $this->packagingTypePayload($packagingType),
            'message' => 'Type d’emballage créé.',
        ], 201);
    }

    public function update(PackagingTypeRequest $request, PackagingTypeManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $packagingType = $service->updatePackagingType($data['encrypted_id'], $data);

        return response()->json([
            'packaging_type' => $this->packagingTypePayload($packagingType),
            'message' => 'Type d’emballage mis à jour.',
        ]);
    }

    public function destroy(DeletePackagingTypeRequest $request, PackagingTypeManagementService $service): JsonResponse
    {
        $service->deletePackagingType($request->validated('encrypted_id'));

        return response()->json(['message' => 'Type d’emballage supprimé.']);
    }

    public function restore(RestorePackagingTypeRequest $request, PackagingTypeManagementService $service): JsonResponse
    {
        $packagingType = $service->restorePackagingType($request->validated('encrypted_id'));

        return response()->json([
            'packaging_type' => $this->packagingTypePayload($packagingType),
            'message' => 'Type d’emballage restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function packagingTypePayload(PackagingType $packagingType): array
    {
        return [
            'encrypted_id' => $packagingType->encrypted_id,
            'code' => $packagingType->code,
            'name' => $packagingType->name,
            'description' => $packagingType->description,
            'is_reusable' => $packagingType->is_reusable,
            'is_active' => $packagingType->is_active,
            'deleted_at' => $packagingType->deleted_at,
        ];
    }
}
