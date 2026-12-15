<?php

namespace App\Services;

use App\Enums\PackagingCondition;
use App\Enums\PackagingInventoryStatus;
use App\Interfaces\PackagingInventoryManagementInterface;
use App\Models\Packaging;
use App\Models\PackagingInventory;
use App\Models\PackagingInventoryItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingInventoryManagementService
{
    public function __construct(private PackagingInventoryManagementInterface $packagingInventoryRepository) {}

    /** @param array<string, int|string> $filters */
    public function inventories(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            $warehouseId = $this->decryptId($filters['warehouse_encrypted_id'], 'warehouse_encrypted_id');

            if ($this->packagingInventoryRepository->activeWarehouseById($warehouseId) === null) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouseId;
        }

        return $this->packagingInventoryRepository->paginateInventories($filters, $perPage);
    }

    public function inventory(string $encryptedId): PackagingInventory
    {
        $inventory = $this->packagingInventoryRepository->inventoryById(
            $this->decryptId($encryptedId, 'encrypted_id'),
        );

        if ($inventory === null) {
            throw ValidationException::withMessages(['encrypted_id' => 'Cet inventaire est introuvable.']);
        }

        return $inventory;
    }

    /** @param array{warehouse_encrypted_id: string, inventory_date: string, notes?: string|null} $data */
    public function createInventory(array $data, User $actor): PackagingInventory
    {
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'], 'warehouse_encrypted_id');
        $warehouse = $this->packagingInventoryRepository->activeWarehouseById($warehouseId);

        if ($warehouse === null) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
            ]);
        }

        $packagings = $this->packagingInventoryRepository->activePackagingSnapshot($warehouseId);

        if ($packagings->isEmpty()) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Aucun emballage actif n’est disponible pour cet inventaire.',
            ]);
        }

        $items = [];

        foreach ($packagings as $packaging) {
            $items = [...$items, ...$this->inventoryItemSnapshot($packaging)];
        }

        $reference = sprintf(
            'INV-%s-%s-%s',
            str_replace('-', '', $data['inventory_date']),
            $warehouse->code,
            Str::upper(Str::random(6)),
        );

        return $this->packagingInventoryRepository->createInventory(
            [
                'reference' => $reference,
                'warehouse_id' => $warehouseId,
                'status' => PackagingInventoryStatus::DRAFT,
                'inventory_date' => $data['inventory_date'],
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ],
            $items,
        );
    }

    public function startInventory(string $encryptedId): PackagingInventory
    {
        $inventory = $this->inventory($encryptedId);

        if ($inventory->status !== PackagingInventoryStatus::DRAFT) {
            throw ValidationException::withMessages(['status' => 'Seul un inventaire en brouillon peut être démarré.']);
        }

        return $this->packagingInventoryRepository->startInventory($inventory);
    }

    /** @param list<array{encrypted_id: string, counted_quantity: int, notes?: string|null}> $counts */
    public function saveCounts(string $encryptedId, array $counts, User $actor): PackagingInventory
    {
        $inventory = $this->inventory($encryptedId);

        if ($inventory->status !== PackagingInventoryStatus::IN_PROGRESS) {
            throw ValidationException::withMessages(['status' => 'Les comptages ne sont modifiables que pendant un inventaire en cours.']);
        }

        $itemsById = $inventory->items->keyBy('id');
        $countedItemIds = [];
        $items = [];

        foreach ($counts as $count) {
            $itemId = $this->decryptId($count['encrypted_id'], 'items');

            if ($itemsById->has($itemId) === false) {
                throw ValidationException::withMessages(['items' => 'Un élément sélectionné ne fait pas partie de cet inventaire.']);
            }

            if (in_array($itemId, $countedItemIds, true)) {
                throw ValidationException::withMessages(['items' => 'Un élément ne peut être compté qu’une seule fois par requête.']);
            }

            $countedItemIds[] = $itemId;
            $items[] = [
                'item_id' => $itemId,
                'counted_quantity' => $count['counted_quantity'],
                'notes' => $count['notes'] ?? null,
            ];
        }

        return $this->packagingInventoryRepository->saveItemCounts($inventory, $items, $actor->id);
    }

    public function submitInventory(string $encryptedId): PackagingInventory
    {
        $inventory = $this->inventory($encryptedId);

        if ($inventory->status !== PackagingInventoryStatus::IN_PROGRESS) {
            throw ValidationException::withMessages(['status' => 'Seul un inventaire en cours peut être soumis à validation.']);
        }

        if ($inventory->items->contains(fn (PackagingInventoryItem $item): bool => $item->counted_quantity === null)) {
            throw ValidationException::withMessages(['items' => 'Tous les éléments doivent être comptés avant la soumission.']);
        }

        return $this->packagingInventoryRepository->submitInventory($inventory);
    }

    public function validateInventory(string $encryptedId, User $actor): PackagingInventory
    {
        $inventory = $this->inventory($encryptedId);

        if ($inventory->status !== PackagingInventoryStatus::PENDING_VALIDATION) {
            throw ValidationException::withMessages(['status' => 'Seul un inventaire en attente peut être validé.']);
        }

        return $this->packagingInventoryRepository->validateInventory($inventory, $actor->id);
    }

    public function cancelInventory(string $encryptedId, string $reason, User $actor): PackagingInventory
    {
        $inventory = $this->inventory($encryptedId);

        if (in_array($inventory->status, [PackagingInventoryStatus::VALIDATED, PackagingInventoryStatus::CANCELLED], true)) {
            throw ValidationException::withMessages(['status' => 'Cet inventaire ne peut plus être annulé.']);
        }

        return $this->packagingInventoryRepository->cancelInventory($inventory, $reason, $actor->id);
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function warehouseOptions(): Collection
    {
        return $this->packagingInventoryRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    /** @return array<string, mixed> */
    private function inventoryItemSnapshot(Packaging $packaging): array
    {
        $stock = $packaging->stocks->first();
        $expectedQuantities = [
            PackagingCondition::FULL->value => $stock?->full_quantity ?? 0,
            PackagingCondition::EMPTY->value => $stock?->empty_quantity ?? 0,
            PackagingCondition::DAMAGED->value => $stock?->damaged_quantity ?? 0,
        ];

        return collect($expectedQuantities)
            ->map(fn (int $quantity, string $condition): array => [
                'packaging_id' => $packaging->id,
                'condition' => $condition,
                'expected_quantity' => $quantity,
                'unit_cost' => $packaging->cost_price,
            ])
            ->values()
            ->all();
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $field => 'La référence sélectionnée est invalide.',
            ]);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([
                $field => 'La référence sélectionnée est invalide.',
            ]);
        }

        return (int) $id;
    }
}
