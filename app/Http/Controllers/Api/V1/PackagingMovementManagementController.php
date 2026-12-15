<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PackagingCondition;
use App\Enums\PackagingMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingMovementManagement\PackagingMovementIndexRequest;
use App\Models\PackagingMovement;
use App\Services\PackagingMovementManagementService;
use Illuminate\Http\JsonResponse;

class PackagingMovementManagementController extends Controller
{
    public function index(
        PackagingMovementIndexRequest $request,
        PackagingMovementManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $movements = $service->movements($filters, (int) ($filters['per_page'] ?? 10));

        return response()->json([
            'data' => collect($movements->items())
                ->map(fn (PackagingMovement $movement): array => $this->movementPayload($movement))
                ->values(),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'total' => $movements->total(),
            ],
            'warehouses' => $service->warehouseOptions(),
            'types' => array_map(fn (PackagingMovementType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], PackagingMovementType::cases()),
            'conditions' => array_map(fn (PackagingCondition $condition): array => [
                'value' => $condition->value,
                'label' => $condition->label(),
            ], PackagingCondition::cases()),
        ]);
    }

    /** @return array<string, mixed> */
    private function movementPayload(PackagingMovement $movement): array
    {
        return [
            'reference' => $movement->reference,
            'warehouse' => [
                'encrypted_id' => $movement->warehouse?->encrypted_id,
                'code' => $movement->warehouse?->code,
                'name' => $movement->warehouse?->name ?? 'Dépôt supprimé',
            ],
            'packaging' => [
                'encrypted_id' => $movement->packaging?->encrypted_id,
                'code' => $movement->packaging?->code,
                'name' => $movement->packaging?->name ?? 'Emballage supprimé',
                'size' => $movement->packaging?->size,
            ],
            'type' => $movement->type,
            'type_label' => PackagingMovementType::tryFrom($movement->type)?->label() ?? $movement->type,
            'condition' => $movement->condition,
            'condition_label' => PackagingCondition::tryFrom($movement->condition)?->label() ?? $movement->condition,
            'quantity' => $movement->quantity,
            'document_reference' => $movement->document_reference,
            'reason' => $movement->reason,
            'created_by' => $movement->createdBy?->name ?? 'Utilisateur supprimé',
            'occurred_at' => $movement->occurred_at?->toIso8601String(),
        ];
    }
}
