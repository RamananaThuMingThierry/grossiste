<?php

namespace App\Services;

use App\Enums\StockInventoryStatus;
use App\Enums\StockInventoryType;
use App\Enums\StockMovementType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProductStockInventoryService
{
    public function __construct(private CategoryManagementInterface $repository, private ProductStockAdjustmentService $adjustments) {}

    /** @param array{product_encrypted_id: string, warehouse_encrypted_id: string, inventory_date: string, name?: ?string, notes?: ?string} $data */
    public function create(array $data, int $actorId): StockInventoryItem
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'], 'warehouse_encrypted_id');

        return $this->repository->withLockedProduct($productId, function (Product $product) use ($data, $warehouseId, $actorId): StockInventoryItem {
            $this->ensureStockCanBeCounted($product, $warehouseId);
            $stock = $this->repository->productStockForWarehouse($product, $warehouseId);

            return $this->repository->createProductStockInventory([
                'reference' => 'INV-'.Str::ulid(),
                'warehouse_id' => $warehouseId,
                'name' => $data['name'] ?? null,
                'type' => StockInventoryType::PARTIAL->value,
                'status' => StockInventoryStatus::DRAFT,
                'inventory_date' => $data['inventory_date'],
                'created_by' => $actorId,
                'notes' => $data['notes'] ?? null,
            ], ['product_id' => $product->id, ...$this->snapshot($stock)]);
        });
    }

    /** @param array{warehouse_encrypted_id: string, inventory_date: string, name?: ?string, notes?: ?string} $data */
    public function createFull(array $data, int $actorId): StockInventory
    {
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'], 'warehouse_encrypted_id');

        return $this->repository->withLockedTrackedProducts(function (Collection $products) use ($data, $warehouseId, $actorId): StockInventory {
            $this->ensureWarehouseCanBeCounted($warehouseId);

            if ($products->isEmpty()) {
                throw ValidationException::withMessages(['products' => 'Aucun produit avec un suivi de stock actif.']);
            }

            $stocks = $this->repository->inventoryStocks($warehouseId, $products->pluck('id')->all());
            $items = $products->map(fn (Product $product): array => [
                'product_id' => $product->id,
                ...$this->snapshot($stocks->get($product->id)),
            ])->all();

            return $this->repository->createFullStockInventory([
                'reference' => 'INV-'.Str::ulid(),
                'warehouse_id' => $warehouseId,
                'name' => $data['name'] ?? null,
                'type' => StockInventoryType::FULL->value,
                'status' => StockInventoryStatus::IN_PROGRESS,
                'inventory_date' => $data['inventory_date'],
                'started_at' => now(),
                'created_by' => $actorId,
                'notes' => $data['notes'] ?? null,
            ], $items);
        });
    }

    public function inventoryDetails(string $inventoryEncryptedId, ?StockInventoryType $type = null): StockInventory
    {
        return $this->repository->stockInventory($this->decryptId($inventoryEncryptedId, 'inventory_encrypted_id'), $type);
    }

    /**
     * @param  array{inventory_encrypted_id: string, action: string, counts?: list<array{id: int, counted_quantity: numeric, damaged_quantity: numeric, notes?: ?string}>, cancellation_reason?: string}  $data
     */
    public function updateFull(array $data, int $actorId): StockInventory
    {
        $inventoryId = $this->decryptId($data['inventory_encrypted_id'], 'inventory_encrypted_id');

        return $this->repository->withLockedFullStockInventory($inventoryId, function (StockInventory $inventory) use ($data, $actorId): StockInventory {
            $action = $data['action'];
            if (($action === 'validate' && $inventory->status === StockInventoryStatus::VALIDATED)
                || ($action === 'cancel' && $inventory->status === StockInventoryStatus::CANCELLED)) {
                return $inventory;
            }

            if ($action === 'cancel') {
                $this->cancel($inventory, $data['cancellation_reason'], $actorId);
            } else {
                $this->ensureWarehouseCanBeCounted($inventory->warehouse_id);

                match ($action) {
                    'start', 'recount' => $this->startFullCount($inventory, $action === 'recount'),
                    'count', 'submit' => $this->saveFullCount($inventory, $data['counts'] ?? [], $actorId, $action === 'submit'),
                    'validate' => $this->validateFullCount($inventory, $actorId),
                };
            }

            $this->repository->saveFullStockInventory($inventory);

            return $inventory;
        });
    }

    /**
     * @param array{
     *     product_encrypted_id: string, inventory_encrypted_id: string, action: string,
     *     counted_quantity?: numeric, damaged_quantity?: numeric, notes?: ?string, cancellation_reason?: string
     * } $data
     */
    public function update(array $data, int $actorId): StockInventoryItem
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $inventoryId = $this->decryptId($data['inventory_encrypted_id'], 'inventory_encrypted_id');

        return $this->repository->withLockedProduct($productId, function (Product $product) use ($data, $inventoryId, $actorId): StockInventoryItem {
            $item = $this->repository->productStockInventoryItem($product, $inventoryId);
            $inventory = $item->inventory;
            $action = $data['action'];

            if ($inventory->type === StockInventoryType::FULL->value || (int) $inventory->items_count !== 1) {
                throw ValidationException::withMessages(['inventory_encrypted_id' => 'Ouvrez cet inventaire depuis la liste des inventaires pour le gérer dans son ensemble.']);
            }

            if (($action === 'validate' && $inventory->status === StockInventoryStatus::VALIDATED)
                || ($action === 'cancel' && $inventory->status === StockInventoryStatus::CANCELLED)) {
                return $item;
            }

            if ($action !== 'cancel') {
                $this->ensureStockCanBeCounted($product, $inventory->warehouse_id);
            }

            match ($action) {
                'start', 'recount' => $this->startCount($item, $product, $action === 'recount'),
                'count', 'submit' => $this->saveCount($item, $data, $actorId),
                'validate' => $this->validateCount($item, $product, $actorId),
                'cancel' => $this->cancel($inventory, $data['cancellation_reason'], $actorId),
            };

            $this->repository->saveProductStockInventory($item);

            return $item;
        });
    }

    private function startFullCount(StockInventory $inventory, bool $recount): void
    {
        $this->requireStatus($inventory, $recount ? StockInventoryStatus::PENDING_VALIDATION : StockInventoryStatus::DRAFT);
        $stocks = $this->repository->inventoryStocks($inventory->warehouse_id, $inventory->items->pluck('product_id')->all());

        foreach ($inventory->items as $item) {
            $this->resetCount($item, $stocks->get($item->product_id));
        }

        $this->markCountStarted($inventory);
    }

    /** @param list<array{id: int, counted_quantity: numeric, damaged_quantity: numeric, notes?: ?string}> $counts */
    private function saveFullCount(StockInventory $inventory, array $counts, int $actorId, bool $submit): void
    {
        $this->requireStatus($inventory, StockInventoryStatus::IN_PROGRESS);
        $items = $inventory->items->keyBy('id');

        foreach ($counts as $count) {
            $item = $items->get($count['id']);
            if ($item === null) {
                throw ValidationException::withMessages(['counts' => 'Une ligne de comptage ne fait pas partie de cet inventaire.']);
            }

            $this->recordCount($item, $count, $actorId);
        }

        if ($submit) {
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['counts' => 'Cet inventaire ne contient aucun produit à compter.']);
            }

            foreach ($items as $item) {
                $this->requireCompleteCount($item);
            }

            $this->markCountSubmitted($inventory);
        }
    }

    private function validateFullCount(StockInventory $inventory, int $actorId): void
    {
        $this->requireStatus($inventory, StockInventoryStatus::PENDING_VALIDATION);
        if ($inventory->items->isEmpty()) {
            throw ValidationException::withMessages(['counts' => 'Cet inventaire ne contient aucun produit à compter.']);
        }

        $stocks = $this->repository->inventoryStocks($inventory->warehouse_id, $inventory->items->pluck('product_id')->all());
        $this->markCountValidated($inventory, $actorId);

        foreach ($inventory->items as $item) {
            $product = $item->product;
            if ($product->trashed() || ! $product->track_stock) {
                throw ValidationException::withMessages(['counts' => 'Le produit '.$product->code.' ne peut plus être inventorié.']);
            }

            $item->setRelation('inventory', $inventory);
            $stock = $stocks->get($item->product_id) ?? new Stock(['product_id' => $item->product_id, 'warehouse_id' => $inventory->warehouse_id]);
            $this->applyCount($item, $stock, $actorId);
        }
    }

    private function startCount(StockInventoryItem $item, Product $product, bool $recount): void
    {
        $inventory = $item->inventory;
        $this->requireStatus($inventory, $recount ? StockInventoryStatus::PENDING_VALIDATION : StockInventoryStatus::DRAFT);
        $stock = $this->repository->productStockForWarehouse($product, $inventory->warehouse_id);
        $this->resetCount($item, $stock);
        $this->markCountStarted($inventory);
    }

    private function resetCount(StockInventoryItem $item, ?Stock $stock): void
    {
        $item->fill([
            ...$this->snapshot($stock),
            'counted_quantity' => null,
            'damaged_quantity' => null,
            'counted_by' => null,
            'counted_at' => null,
            'notes' => null,
        ]);
    }

    private function markCountStarted(StockInventory $inventory): void
    {
        $inventory->status = StockInventoryStatus::IN_PROGRESS;
        $inventory->started_at ??= now();
        $inventory->completed_at = null;
    }

    /** @param array{action: string, counted_quantity?: numeric, damaged_quantity?: numeric, notes?: ?string} $data */
    private function saveCount(StockInventoryItem $item, array $data, int $actorId): void
    {
        $this->requireStatus($item->inventory, StockInventoryStatus::IN_PROGRESS);
        $this->recordCount($item, $data, $actorId);

        if ($data['action'] === 'submit') {
            $this->markCountSubmitted($item->inventory);
        }
    }

    /** @param array{counted_quantity: numeric, damaged_quantity: numeric, notes?: ?string} $data */
    private function recordCount(StockInventoryItem $item, array $data, int $actorId): void
    {
        $item->fill([
            'counted_quantity' => $data['counted_quantity'],
            'damaged_quantity' => $data['damaged_quantity'],
            'notes' => $data['notes'] ?? null,
        ]);
        if ($item->isDirty() || $item->counted_at === null) {
            $item->counted_by = $actorId;
            $item->counted_at = now();
        }

    }

    private function markCountSubmitted(StockInventory $inventory): void
    {
        $inventory->status = StockInventoryStatus::PENDING_VALIDATION;
        $inventory->completed_at = now();
    }

    private function validateCount(StockInventoryItem $item, Product $product, int $actorId): void
    {
        $inventory = $item->inventory;
        $this->requireStatus($inventory, StockInventoryStatus::PENDING_VALIDATION);
        $stock = $this->repository->productStockForWarehouse($product, $inventory->warehouse_id);
        $this->markCountValidated($inventory, $actorId);
        $this->applyCount($item, $stock, $actorId);
    }

    private function requireCompleteCount(StockInventoryItem $item): void
    {
        if ($item->counted_quantity === null || $item->damaged_quantity === null || $item->counted_at === null) {
            throw ValidationException::withMessages(['counted_quantity' => 'Le comptage est incomplet. Reprenez le comptage avant de valider.']);
        }
    }

    private function markCountValidated(StockInventory $inventory, int $actorId): void
    {
        $inventory->status = StockInventoryStatus::VALIDATED;
        $inventory->validated_by = $actorId;
        $inventory->validated_at = now();
    }

    private function applyCount(StockInventoryItem $item, Stock $stock, int $actorId): void
    {
        $this->requireCompleteCount($item);
        $inventory = $item->inventory;
        $snapshot = $this->snapshot($stock);
        if ($snapshot['expected_quantity'] !== $item->expected_quantity
            || $snapshot['expected_damaged_quantity'] !== $item->expected_damaged_quantity) {
            throw new ConflictHttpException('Les quantités attendues ne correspondent plus au stock. Reprenez le comptage avant de valider.');
        }

        $stock->fill(['quantity' => $item->counted_quantity, 'damaged_quantity' => $item->damaged_quantity]);
        if ($stock->last_counted_at === null || $stock->last_counted_at->lt($item->counted_at)) {
            $stock->last_counted_at = $item->counted_at;
        }

        $validatedAt = $inventory->validated_at;
        $delta = BigDecimal::of($item->variance());
        $damagedChanged = $item->expected_damaged_quantity !== $item->damaged_quantity;
        $movement = null;
        if (! $delta->isZero() || $damagedChanged) {
            $stock->last_movement_at = $validatedAt;
            $type = match (true) {
                $delta->isPositive() => StockMovementType::INVENTORY_GAIN,
                $delta->isNegative() => StockMovementType::INVENTORY_LOSS,
                default => StockMovementType::CORRECTION,
            };
            $movement = [
                'type' => $type->value,
                'quantity_delta' => (string) $delta,
                'quantity_before' => $item->expected_quantity,
                'quantity_after' => $item->counted_quantity,
                'document_reference' => $inventory->reference,
                'reason' => 'Validation de l’inventaire '.$inventory->reference.'.',
                'notes' => $damagedChanged ? "Quantité endommagée de {$item->expected_damaged_quantity} à {$item->damaged_quantity}." : null,
                'created_by' => $actorId,
                'occurred_at' => $validatedAt,
            ];
        }

        $this->repository->saveProductStock($stock, $movement);
        if ($movement !== null) {
            $this->adjustments->recordInventoryAdjustment($item, $movement['reason'], $movement['notes']);
        }
    }

    private function cancel(StockInventory $inventory, string $reason, int $actorId): void
    {
        $this->requireStatus($inventory, StockInventoryStatus::DRAFT, StockInventoryStatus::IN_PROGRESS, StockInventoryStatus::PENDING_VALIDATION);
        $inventory->status = StockInventoryStatus::CANCELLED;
        $inventory->cancelled_by = $actorId;
        $inventory->cancelled_at = now();
        $inventory->cancellation_reason = $reason;
    }

    private function requireStatus(StockInventory $inventory, StockInventoryStatus ...$allowed): void
    {
        if (! in_array($inventory->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Cette opération ne correspond pas à l’état actuel de l’inventaire.']);
        }
    }

    private function ensureStockCanBeCounted(Product $product, int $warehouseId): void
    {
        if (! $product->track_stock) {
            throw ValidationException::withMessages(['product_encrypted_id' => 'Le suivi du stock est désactivé pour ce produit.']);
        }

        $this->ensureWarehouseCanBeCounted($warehouseId);
    }

    private function ensureWarehouseCanBeCounted(int $warehouseId): void
    {
        if (! $this->repository->stockWarehouseIsActive($warehouseId)) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
        }
    }

    /** @return array{expected_quantity: string, expected_damaged_quantity: string, unit_cost: string} */
    private function snapshot(?Stock $stock): array
    {
        return [
            'expected_quantity' => $stock?->quantity ?? '0.000000',
            'expected_damaged_quantity' => $stock?->damaged_quantity ?? '0.000000',
            'unit_cost' => $stock?->average_cost ?? '0.00',
        ];
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
            if (ctype_digit($id)) {
                return (int) $id;
            }
        } catch (DecryptException) {
        }

        throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
    }
}
