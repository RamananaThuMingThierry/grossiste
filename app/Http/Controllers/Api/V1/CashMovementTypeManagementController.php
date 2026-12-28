<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashMovementDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashMovementTypeManagement\CashMovementTypeRequest;
use App\Http\Requests\CashMovementTypeManagement\DeleteCashMovementTypeRequest;
use App\Models\CashMovementType;
use App\Services\CashMovementTypeManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashMovementTypeManagementController extends Controller
{
    public function index(Request $request, CashMovementTypeManagementService $service): JsonResponse
    {
        return response()->json([
            'cash_movement_types' => $service->all()
                ->map(fn (CashMovementType $cashMovementType): array => $this->payload($cashMovementType))
                ->values(),
            'directions' => collect(CashMovementDirection::cases())->map(fn (CashMovementDirection $direction): array => [
                'value' => $direction->value,
                'label' => $direction === CashMovementDirection::IN ? 'Entrée' : 'Sortie',
            ])->values(),
            'abilities' => [
                'create' => $request->user()->can('cash_movement_types.create'),
                'update' => $request->user()->can('cash_movement_types.update'),
                'delete' => $request->user()->can('cash_movement_types.delete'),
            ],
        ]);
    }

    public function store(CashMovementTypeRequest $request, CashMovementTypeManagementService $service): JsonResponse
    {
        $cashMovementType = $service->create($request->validated());

        return response()->json([
            'cash_movement_type' => $this->payload($cashMovementType),
            'message' => 'Type de mouvement créé.',
        ], 201);
    }

    public function update(CashMovementTypeRequest $request, CashMovementTypeManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $cashMovementType = $service->update($data['encrypted_id'], $data);

        return response()->json([
            'cash_movement_type' => $this->payload($cashMovementType),
            'message' => 'Type de mouvement mis à jour.',
        ]);
    }

    public function destroy(DeleteCashMovementTypeRequest $request, CashMovementTypeManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Type de mouvement supprimé.']);
    }

    /** @return array<string, mixed> */
    private function payload(CashMovementType $cashMovementType): array
    {
        return [
            'encrypted_id' => $cashMovementType->encrypted_id,
            'code' => $cashMovementType->code,
            'name' => $cashMovementType->name,
            'direction' => $cashMovementType->direction->value,
            'direction_label' => $cashMovementType->direction === CashMovementDirection::IN ? 'Entrée' : 'Sortie',
            'description' => $cashMovementType->description,
            'requires_reason' => $cashMovementType->requires_reason,
            'requires_attachment' => $cashMovementType->requires_attachment,
            'is_system' => $cashMovementType->is_system,
            'is_active' => $cashMovementType->is_active,
            'sort_order' => $cashMovementType->sort_order,
        ];
    }
}
