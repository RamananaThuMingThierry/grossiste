<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingManagement\DeletePackagingRequest;
use App\Http\Requests\PackagingManagement\PackagingRequest;
use App\Http\Requests\PackagingManagement\RestorePackagingRequest;
use App\Models\Packaging;
use App\Services\PackagingManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PackagingManagementController extends Controller
{
    public function index(Request $request, PackagingManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'packaging_type_encrypted_id' => ['nullable', 'string', 'max:500'],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'size', 'material', 'is_reusable', 'is_returnable', 'is_active'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $packagings = $service->packagings($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($packagings->items())
                ->map(fn (Packaging $packaging): array => $this->packagingPayload($packaging))
                ->values(),
            'meta' => [
                'current_page' => $packagings->currentPage(),
                'last_page' => $packagings->lastPage(),
                'total' => $packagings->total(),
            ],
            'packaging_types' => $service->packagingTypeOptions()->values(),
            'abilities' => [
                'create' => $actor->can('packagings.create'),
                'update' => $actor->can('packagings.update'),
                'delete' => $actor->can('packagings.delete'),
                'restore' => $actor->can('packagings.restore'),
            ],
        ]);
    }

    public function store(PackagingRequest $request, PackagingManagementService $service): JsonResponse
    {
        $packaging = $service->createPackaging($request->validated(), $request->user());

        return response()->json([
            'packaging' => $this->packagingPayload($packaging),
            'message' => 'Emballage créé.',
        ], 201);
    }

    public function update(PackagingRequest $request, PackagingManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $packaging = $service->updatePackaging($data['encrypted_id'], $data, $request->user());

        return response()->json([
            'packaging' => $this->packagingPayload($packaging),
            'message' => 'Emballage mis à jour.',
        ]);
    }

    public function destroy(DeletePackagingRequest $request, PackagingManagementService $service): JsonResponse
    {
        $service->deletePackaging($request->validated('encrypted_id'));

        return response()->json(['message' => 'Emballage supprimé.']);
    }

    public function restore(RestorePackagingRequest $request, PackagingManagementService $service): JsonResponse
    {
        $packaging = $service->restorePackaging($request->validated('encrypted_id'));

        return response()->json([
            'packaging' => $this->packagingPayload($packaging),
            'message' => 'Emballage restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function packagingPayload(Packaging $packaging): array
    {
        return [
            'encrypted_id' => $packaging->encrypted_id,
            'packaging_type_encrypted_id' => $packaging->packagingType?->encrypted_id,
            'packaging_type_name' => $packaging->packagingType?->name,
            'packaging_type_code' => $packaging->packagingType?->code,
            'code' => $packaging->code,
            'name' => $packaging->name,
            'description' => $packaging->description,
            'size' => $packaging->size,
            'material' => $packaging->material,
            'image_url' => $packaging->image ? Storage::disk('public')->url($packaging->image) : null,
            'is_reusable' => $packaging->is_reusable,
            'is_returnable' => $packaging->is_returnable,
            'is_deposit_required' => $packaging->is_deposit_required,
            'deposit_amount' => $packaging->deposit_amount,
            'cost_price' => $packaging->cost_price,
            'is_active' => $packaging->is_active,
            'deleted_at' => $packaging->deleted_at,
        ];
    }
}
