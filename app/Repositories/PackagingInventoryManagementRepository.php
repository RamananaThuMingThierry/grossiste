<?php

namespace App\Repositories;

use App\Enums\PackagingCondition;
use App\Enums\PackagingInventoryStatus;
use App\Enums\PackagingMovementType;
use App\Interfaces\PackagingInventoryManagementInterface;
use App\Models\Packaging;
use App\Models\PackagingInventory;
use App\Models\PackagingInventoryItem;
use App\Models\PackagingMovement;
use App\Models\PackagingStock;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackagingInventoryManagementRepository implements PackagingInventoryManagementInterface
{
    public function paginateInventories(array $filters, int $perPage): LengthAwarePaginator
    {
        return PackagingInventory::query()
            ->with([
                'warehouse:id,code,name',
                'createdBy:id,name',
                'validatedBy:id,name',
                'cancelledBy:id,name',
            ])
            ->withCount('items')
            ->withCount(['items as counted_items_count' => fn (Builder $query) => $query->whereNotNull('counted_quantity')])
            ->when(isset($filters['warehouse_id']), fn (Builder $query) => $query->where('warehouse_id', $filters['warehouse_id']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('warehouse', function (Builder $warehouseQuery) use ($search): void {
                            $warehouseQuery->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('inventory_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function activeWarehouseById(int $warehouseId): ?Warehouse
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->whereKey($warehouseId)
            ->first(['id', 'code', 'name']);
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function activePackagingSnapshot(int $warehouseId): Collection
    {
        return Packaging::query()
            ->where('is_active', true)
            ->with(['stocks' => fn ($query) => $query->where('warehouse_id', $warehouseId)])
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'cost_price']);
    }

    public function inventoryById(int $inventoryId): ?PackagingInventory
    {
        return PackagingInventory::query()
            ->with([
                'warehouse:id,code,name',
                'createdBy:id,name',
                'validatedBy:id,name',
                'cancelledBy:id,name',
                'items' => fn ($query) => $query->with(['packaging:id,code,name,size', 'countedBy:id,name'])
                    ->orderBy('packaging_id')
                    ->orderBy('condition'),
            ])
            ->withCount('items')
            ->withCount(['items as counted_items_count' => fn (Builder $query) => $query->whereNotNull('counted_quantity')])
            ->find($inventoryId);
    }

    public function createInventory(array $attributes, array $items): PackagingInventory
    {
        return DB::transaction(function () use ($attributes, $items): PackagingInventory {
            $inventory = PackagingInventory::query()->create($attributes);
            $inventory->items()->createMany($items);

            return $this->refreshedInventory($inventory->id);
        });
    }

    public function startInventory(PackagingInventory $inventory): PackagingInventory
    {
        return DB::transaction(function () use ($inventory): PackagingInventory {
            $lockedInventory = PackagingInventory::query()->lockForUpdate()->findOrFail($inventory->id);

            if ($lockedInventory->status !== PackagingInventoryStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seul un inventaire en brouillon peut être démarré.']);
            }

            $lockedInventory->fill([
                'status' => PackagingInventoryStatus::IN_PROGRESS,
                'started_at' => now(),
            ])->save();

            return $this->refreshedInventory($lockedInventory->id);
        });
    }

    public function saveItemCounts(PackagingInventory $inventory, array $items, int $actorId): PackagingInventory
    {
        return DB::transaction(function () use ($inventory, $items, $actorId): PackagingInventory {
            $lockedInventory = PackagingInventory::query()->lockForUpdate()->findOrFail($inventory->id);

            if ($lockedInventory->status !== PackagingInventoryStatus::IN_PROGRESS) {
                throw ValidationException::withMessages(['status' => 'Les comptages ne sont modifiables que pendant un inventaire en cours.']);
            }

            foreach ($items as $itemData) {
                $inventoryItem = PackagingInventoryItem::query()
                    ->where('packaging_inventory_id', $lockedInventory->id)
                    ->whereKey($itemData['item_id'])
                    ->first();

                if ($inventoryItem === null) {
                    throw ValidationException::withMessages(['items' => 'Un élément sélectionné ne fait pas partie de cet inventaire.']);
                }

                $inventoryItem->fill([
                    'counted_quantity' => $itemData['counted_quantity'],
                    'counted_by' => $actorId,
                    'counted_at' => now(),
                    'notes' => $itemData['notes'],
                ])->save();
            }

            return $this->refreshedInventory($lockedInventory->id);
        });
    }

    public function submitInventory(PackagingInventory $inventory): PackagingInventory
    {
        return DB::transaction(function () use ($inventory): PackagingInventory {
            $lockedInventory = PackagingInventory::query()->with('items')->lockForUpdate()->findOrFail($inventory->id);

            if ($lockedInventory->status !== PackagingInventoryStatus::IN_PROGRESS) {
                throw ValidationException::withMessages(['status' => 'Seul un inventaire en cours peut être soumis à validation.']);
            }

            if ($lockedInventory->items->contains(fn (PackagingInventoryItem $item): bool => $item->counted_quantity === null)) {
                throw ValidationException::withMessages(['items' => 'Tous les éléments doivent être comptés avant la soumission.']);
            }

            $lockedInventory->fill([
                'status' => PackagingInventoryStatus::PENDING_VALIDATION,
                'completed_at' => now(),
            ])->save();

            return $this->refreshedInventory($lockedInventory->id);
        });
    }

    public function validateInventory(PackagingInventory $inventory, int $actorId): PackagingInventory
    {
        return DB::transaction(function () use ($inventory, $actorId): PackagingInventory {
            $lockedInventory = PackagingInventory::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($inventory->id);

            if ($lockedInventory->status !== PackagingInventoryStatus::PENDING_VALIDATION) {
                throw ValidationException::withMessages(['status' => 'Seul un inventaire en attente peut être validé.']);
            }

            foreach ($lockedInventory->items as $item) {
                if ($item->counted_quantity === null) {
                    throw ValidationException::withMessages(['items' => 'Tous les éléments doivent être comptés avant la validation.']);
                }

                $quantityColumn = match ($item->condition) {
                    PackagingCondition::FULL => 'full_quantity',
                    PackagingCondition::EMPTY => 'empty_quantity',
                    PackagingCondition::DAMAGED => 'damaged_quantity',
                };

                $stock = PackagingStock::query()
                    ->where('warehouse_id', $lockedInventory->warehouse_id)
                    ->where('packaging_id', $item->packaging_id)
                    ->lockForUpdate()
                    ->first() ?? new PackagingStock([
                        'warehouse_id' => $lockedInventory->warehouse_id,
                        'packaging_id' => $item->packaging_id,
                    ]);

                $variance = $item->counted_quantity - $item->expected_quantity;
                $stock->{$quantityColumn} = $item->counted_quantity;
                $stock->last_counted_at = now();
                $stock->save();

                if ($variance !== 0) {
                    PackagingMovement::query()->create([
                        'reference' => sprintf('INV-%d-%d', $lockedInventory->id, $item->id),
                        'warehouse_id' => $lockedInventory->warehouse_id,
                        'packaging_id' => $item->packaging_id,
                        'type' => $variance > 0
                            ? PackagingMovementType::INVENTORY_GAIN->value
                            : PackagingMovementType::INVENTORY_LOSS->value,
                        'condition' => $item->condition->value,
                        'quantity' => abs($variance),
                        'document_reference' => $lockedInventory->reference,
                        'reason' => 'Ajustement après validation de l’inventaire.',
                        'created_by' => $actorId,
                        'occurred_at' => now(),
                    ]);
                }
            }

            $lockedInventory->fill([
                'status' => PackagingInventoryStatus::VALIDATED,
                'validated_by' => $actorId,
                'validated_at' => now(),
            ])->save();

            return $this->refreshedInventory($lockedInventory->id);
        });
    }

    public function cancelInventory(PackagingInventory $inventory, string $reason, int $actorId): PackagingInventory
    {
        return DB::transaction(function () use ($inventory, $reason, $actorId): PackagingInventory {
            $lockedInventory = PackagingInventory::query()->lockForUpdate()->findOrFail($inventory->id);

            if (in_array($lockedInventory->status, [PackagingInventoryStatus::VALIDATED, PackagingInventoryStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['status' => 'Cet inventaire ne peut plus être annulé.']);
            }

            $lockedInventory->fill([
                'status' => PackagingInventoryStatus::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $actorId,
                'cancellation_reason' => $reason,
            ])->save();

            return $this->refreshedInventory($lockedInventory->id);
        });
    }

    private function refreshedInventory(int $inventoryId): PackagingInventory
    {
        return $this->inventoryById($inventoryId)
            ?? throw (new ModelNotFoundException)->setModel(PackagingInventory::class, [$inventoryId]);
    }
}
