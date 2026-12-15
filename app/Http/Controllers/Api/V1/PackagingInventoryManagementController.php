<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PackagingCondition;
use App\Enums\PackagingInventoryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingInventoryManagement\CancelPackagingInventoryRequest;
use App\Http\Requests\PackagingInventoryManagement\CountPackagingInventoryRequest;
use App\Http\Requests\PackagingInventoryManagement\PackagingInventoryIndexRequest;
use App\Http\Requests\PackagingInventoryManagement\StorePackagingInventoryRequest;
use App\Models\PackagingInventory;
use App\Models\PackagingInventoryItem;
use App\Models\User;
use App\Services\PackagingInventoryManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackagingInventoryManagementController extends Controller
{
    public function index(
        PackagingInventoryIndexRequest $request,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $inventories = $service->inventories($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($inventories->items())
                ->map(fn (PackagingInventory $inventory): array => $this->inventoryPayload($inventory))
                ->values(),
            'meta' => [
                'current_page' => $inventories->currentPage(),
                'last_page' => $inventories->lastPage(),
                'total' => $inventories->total(),
            ],
            'warehouses' => $service->warehouseOptions(),
            'statuses' => array_map(fn (PackagingInventoryStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], PackagingInventoryStatus::cases()),
            'conditions' => array_map(fn (PackagingCondition $condition): array => [
                'value' => $condition->value,
                'label' => $condition->label(),
            ], PackagingCondition::cases()),
            'abilities' => $this->abilities($actor),
        ]);
    }

    public function show(
        string $encryptedId,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        return response()->json([
            'inventory' => $this->inventoryPayload($service->inventory($encryptedId)),
        ]);
    }

    public function store(
        StorePackagingInventoryRequest $request,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        $inventory = $service->createInventory($request->validated(), $request->user());

        return response()->json([
            'inventory' => $this->inventoryPayload($inventory),
            'message' => 'Inventaire créé.',
        ], 201);
    }

    public function start(string $encryptedId, PackagingInventoryManagementService $service): JsonResponse
    {
        return response()->json([
            'inventory' => $this->inventoryPayload($service->startInventory($encryptedId)),
            'message' => 'Inventaire démarré.',
        ]);
    }

    public function count(
        CountPackagingInventoryRequest $request,
        string $encryptedId,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        $inventory = $service->saveCounts($encryptedId, $request->validated('items'), $request->user());

        return response()->json([
            'inventory' => $this->inventoryPayload($inventory),
            'message' => 'Comptages enregistrés.',
        ]);
    }

    public function submit(string $encryptedId, PackagingInventoryManagementService $service): JsonResponse
    {
        return response()->json([
            'inventory' => $this->inventoryPayload($service->submitInventory($encryptedId)),
            'message' => 'Inventaire soumis à validation.',
        ]);
    }

    public function validateInventory(
        Request $request,
        string $encryptedId,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        return response()->json([
            'inventory' => $this->inventoryPayload($service->validateInventory($encryptedId, $request->user())),
            'message' => 'Inventaire validé et stock mis à jour.',
        ]);
    }

    public function cancel(
        CancelPackagingInventoryRequest $request,
        string $encryptedId,
        PackagingInventoryManagementService $service,
    ): JsonResponse {
        $inventory = $service->cancelInventory(
            $encryptedId,
            $request->validated('cancellation_reason'),
            $request->user(),
        );

        return response()->json([
            'inventory' => $this->inventoryPayload($inventory),
            'message' => 'Inventaire annulé.',
        ]);
    }

    /** @return array<string, bool> */
    private function abilities(User $actor): array
    {
        return [
            'create' => $actor->can('packaging.inventories.create'),
            'update' => $actor->can('packaging.inventories.update'),
            'count' => $actor->can('packaging.inventories.count'),
            'validate' => $actor->can('packaging.inventories.validate'),
            'cancel' => $actor->can('packaging.inventories.cancel'),
        ];
    }

    /** @return array<string, mixed> */
    private function inventoryPayload(PackagingInventory $inventory): array
    {
        $payload = [
            'encrypted_id' => $inventory->encrypted_id,
            'reference' => $inventory->reference,
            'warehouse' => [
                'encrypted_id' => $inventory->warehouse?->encrypted_id,
                'code' => $inventory->warehouse?->code,
                'name' => $inventory->warehouse?->name ?? 'Dépôt supprimé',
            ],
            'status' => $inventory->status->value,
            'status_label' => $inventory->status->label(),
            'inventory_date' => $inventory->inventory_date?->toDateString(),
            'created_by' => $inventory->createdBy?->name ?? 'Utilisateur supprimé',
            'notes' => $inventory->notes,
            'cancellation_reason' => $inventory->cancellation_reason,
            'items_count' => $inventory->items_count ?? 0,
            'counted_items_count' => $inventory->counted_items_count ?? 0,
            'started_at' => $inventory->started_at?->toIso8601String(),
            'completed_at' => $inventory->completed_at?->toIso8601String(),
            'validated_at' => $inventory->validated_at?->toIso8601String(),
            'validated_by' => $inventory->validatedBy?->name,
            'cancelled_at' => $inventory->cancelled_at?->toIso8601String(),
            'cancelled_by' => $inventory->cancelledBy?->name,
        ];

        if ($inventory->relationLoaded('items')) {
            $payload['items'] = $inventory->items
                ->map(fn (PackagingInventoryItem $item): array => [
                    'encrypted_id' => $item->encrypted_id,
                    'packaging' => [
                        'encrypted_id' => $item->packaging?->encrypted_id,
                        'code' => $item->packaging?->code,
                        'name' => $item->packaging?->name ?? 'Emballage supprimé',
                        'size' => $item->packaging?->size,
                    ],
                    'condition' => $item->condition->value,
                    'condition_label' => $item->condition->label(),
                    'expected_quantity' => $item->expected_quantity,
                    'counted_quantity' => $item->counted_quantity,
                    'variance' => $item->counted_quantity === null ? null : $item->counted_quantity - $item->expected_quantity,
                    'unit_cost' => $item->unit_cost,
                    'counted_by' => $item->countedBy?->name,
                    'counted_at' => $item->counted_at?->toIso8601String(),
                    'notes' => $item->notes,
                ])
                ->values();
        }

        return $payload;
    }
}
