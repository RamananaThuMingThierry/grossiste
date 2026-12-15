<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnitManagement\DeleteUnitRequest;
use App\Http\Requests\UnitManagement\RestoreUnitRequest;
use App\Http\Requests\UnitManagement\UnitRequest;
use App\Models\Unit;
use App\Services\UnitManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitManagementController extends Controller
{
    public function index(Request $request, UnitManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'symbol', 'is_active', 'allows_decimal'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $units = $service->units($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($units->items())->map(fn (Unit $unit): array => $this->unitPayload($unit))->values(),
            'meta' => [
                'current_page' => $units->currentPage(),
                'last_page' => $units->lastPage(),
                'total' => $units->total(),
            ],
            'abilities' => [
                'create' => $actor->can('units.create'),
                'update' => $actor->can('units.update'),
                'delete' => $actor->can('units.delete'),
                'restore' => $actor->can('units.restore'),
            ],
        ]);
    }

    public function store(UnitRequest $request, UnitManagementService $service): JsonResponse
    {
        $unit = $service->createUnit($request->validated());

        return response()->json([
            'unit' => $this->unitPayload($unit),
            'message' => 'Unité créée.',
        ], 201);
    }

    public function update(UnitRequest $request, UnitManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $unit = $service->updateUnit($data['encrypted_id'], $data);

        return response()->json([
            'unit' => $this->unitPayload($unit),
            'message' => 'Unité mise à jour.',
        ]);
    }

    public function destroy(DeleteUnitRequest $request, UnitManagementService $service): JsonResponse
    {
        $service->deleteUnit($request->validated('encrypted_id'));

        return response()->json(['message' => 'Unité supprimée.']);
    }

    public function restore(RestoreUnitRequest $request, UnitManagementService $service): JsonResponse
    {
        $unit = $service->restoreUnit($request->validated('encrypted_id'));

        return response()->json([
            'unit' => $this->unitPayload($unit),
            'message' => 'Unité restaurée.',
        ]);
    }

    /** @return array<string, mixed> */
    private function unitPayload(Unit $unit): array
    {
        return [
            'encrypted_id' => $unit->encrypted_id,
            'code' => $unit->code,
            'name' => $unit->name,
            'symbol' => $unit->symbol,
            'description' => $unit->description,
            'allows_decimal' => $unit->allows_decimal,
            'is_active' => $unit->is_active,
            'deleted_at' => $unit->deleted_at,
        ];
    }
}
