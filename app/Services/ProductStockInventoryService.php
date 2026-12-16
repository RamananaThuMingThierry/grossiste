<?php

namespace App\Services;

use App\Enums\StockInventoryStatus;
use App\Enums\StockInventoryType;
use App\Enums\StockMovementType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockInventoryItem;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Encryption\DecryptException;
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

            if ((int) $inventory->items_count !== 1) {
                throw ValidationException::withMessages(['inventory_encrypted_id' => 'Cet inventaire regroupe plusieurs produits et doit être géré dans son ensemble.']);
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
                'cancel' => $this->cancel($item, $data['cancellation_reason'], $actorId),
            };

            $this->repository->saveProductStockInventory($item);

            return $item;
        });
    }

    private function startCount(StockInventoryItem $item, Product $product, bool $recount): void
    {
        $inventory = $item->inventory;
        $this->requireStatus($item, $recount ? StockInventoryStatus::PENDING_VALIDATION : StockInventoryStatus::DRAFT);
        $stock = $this->repository->productStockForWarehouse($product, $inventory->warehouse_id);

        $item->fill([
            ...$this->snapshot($stock),
            'counted_quantity' => null,
            'damaged_quantity' => null,
            'counted_by' => null,
            'counted_at' => null,
            'notes' => null,
        ]);
        $inventory->status = StockInventoryStatus::IN_PROGRESS;
        $inventory->started_at ??= now();
        $inventory->completed_at = null;
    }

    /** @param array{action: string, counted_quantity?: numeric, damaged_quantity?: numeric, notes?: ?string} $data */
    private function saveCount(StockInventoryItem $item, array $data, int $actorId): void
    {
        $this->requireStatus($item, StockInventoryStatus::IN_PROGRESS);
        $item->fill([
            'counted_quantity' => $data['counted_quantity'],
            'damaged_quantity' => $data['damaged_quantity'],
            'notes' => $data['notes'] ?? null,
        ]);
        if ($item->isDirty() || $item->counted_at === null) {
            $item->counted_by = $actorId;
            $item->counted_at = now();
        }

        if ($data['action'] === 'submit') {
            $item->inventory->status = StockInventoryStatus::PENDING_VALIDATION;
            $item->inventory->completed_at = now();
        }
    }

    private function validateCount(StockInventoryItem $item, Product $product, int $actorId): void
    {
        $this->requireStatus($item, StockInventoryStatus::PENDING_VALIDATION);
        if ($item->counted_quantity === null || $item->damaged_quantity === null || $item->counted_at === null) {
            throw ValidationException::withMessages(['counted_quantity' => 'Le comptage est incomplet. Reprenez le comptage avant de valider.']);
        }

        $inventory = $item->inventory;
        $stock = $this->repository->productStockForWarehouse($product, $inventory->warehouse_id);
        $snapshot = $this->snapshot($stock);
        if ($snapshot['expected_quantity'] !== $item->expected_quantity
            || $snapshot['expected_damaged_quantity'] !== $item->expected_damaged_quantity) {
            throw new ConflictHttpException('Les quantités attendues ne correspondent plus au stock. Reprenez le comptage avant de valider.');
        }

        $stock->fill(['quantity' => $item->counted_quantity, 'damaged_quantity' => $item->damaged_quantity]);
        if ($stock->last_counted_at === null || $stock->last_counted_at->lt($item->counted_at)) {
            $stock->last_counted_at = $item->counted_at;
        }

        $validatedAt = now();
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
        $inventory->status = StockInventoryStatus::VALIDATED;
        $inventory->validated_by = $actorId;
        $inventory->validated_at = $validatedAt;

        if ($movement !== null) {
            $this->adjustments->recordInventoryAdjustment($item, $movement['reason'], $movement['notes']);
        }
    }

    private function cancel(StockInventoryItem $item, string $reason, int $actorId): void
    {
        $this->requireStatus($item, StockInventoryStatus::DRAFT, StockInventoryStatus::IN_PROGRESS, StockInventoryStatus::PENDING_VALIDATION);
        $item->inventory->status = StockInventoryStatus::CANCELLED;
        $item->inventory->cancelled_by = $actorId;
        $item->inventory->cancelled_at = now();
        $item->inventory->cancellation_reason = $reason;
    }

    private function requireStatus(StockInventoryItem $item, StockInventoryStatus ...$allowed): void
    {
        if (! in_array($item->inventory->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Cette opération ne correspond pas à l’état actuel de l’inventaire.']);
        }
    }

    private function ensureStockCanBeCounted(Product $product, int $warehouseId): void
    {
        if (! $product->track_stock) {
            throw ValidationException::withMessages(['product_encrypted_id' => 'Le suivi du stock est désactivé pour ce produit.']);
        }

        if (! $this->repository->stockWarehouseIsActive($warehouseId)) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
        }
    }

    /** @return array{expected_quantity: string, expected_damaged_quantity: string, unit_cost: string} */
    private function snapshot(Stock $stock): array
    {
        return [
            'expected_quantity' => $stock->quantity ?? '0.000000',
            'expected_damaged_quantity' => $stock->damaged_quantity ?? '0.000000',
            'unit_cost' => $stock->average_cost ?? '0.00',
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
