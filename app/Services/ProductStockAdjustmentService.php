<?php

namespace App\Services;

use App\Enums\StockAdjustmentStatus;
use App\Enums\StockAdjustmentType;
use App\Enums\StockMovementType;
use App\Interfaces\CategoryManagementInterface;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventoryItem;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProductStockAdjustmentService
{
    public function __construct(private CategoryManagementInterface $repository) {}

    /** @param array<string, mixed> $filters @return array{adjustments: LengthAwarePaginator, warehouses: Collection} */
    public function fullAdjustmentsIndex(array $filters, int $perPage): array
    {
        return ['adjustments' => $this->repository->paginateFullStockAdjustments($filters, $perPage), 'warehouses' => $this->repository->fullStockAdjustmentWarehouses()];
    }

    public function fullAdjustmentDetails(string $encryptedId): StockAdjustment
    {
        return $this->repository->fullStockAdjustment($this->decryptId($encryptedId, 'adjustment_encrypted_id'));
    }

    /** @return Collection<int, Product> */
    public function fullAdjustmentProducts(string $warehouseEncryptedId): Collection
    {
        $warehouseId = $this->decryptId($warehouseEncryptedId, 'warehouse_encrypted_id');
        if (! $this->repository->stockWarehouseIsActive($warehouseId)) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
        }

        return $this->repository->trackedProductsForWarehouse($warehouseId);
    }

    /**
     * @param array{
     *     product_encrypted_id: string, warehouse_encrypted_id: string, type: string,
     *     adjustment_date: string, quantity_after: numeric, reason: string, notes?: ?string
     * } $data
     */
    public function create(array $data, int $actorId): StockAdjustmentItem
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'], 'warehouse_encrypted_id');

        return $this->repository->withLockedProduct($productId, function (Product $product) use ($data, $warehouseId, $actorId): StockAdjustmentItem {
            $stock = $this->stockForAdjustment($product, $warehouseId);
            $type = StockAdjustmentType::from($data['type']);
            $before = $stock->quantity ?? '0.000000';
            $this->requireQuantityChange($type, $before, $data['quantity_after']);

            return $this->repository->createProductStockAdjustment([
                'reference' => 'ADJ-'.Str::ulid(),
                'warehouse_id' => $warehouseId,
                'type' => $type,
                'status' => StockAdjustmentStatus::DRAFT,
                'adjustment_date' => $data['adjustment_date'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
            ], [
                'product_id' => $product->id,
                'quantity_before' => $before,
                'quantity_after' => $data['quantity_after'],
                'unit_cost' => $stock->average_cost ?? '0.00',
            ]);
        });
    }

    /** @param array{warehouse_encrypted_id: string, type: string, adjustment_date: string, reason: string, notes?: ?string, items: list<array{product_encrypted_id: string, quantity_after: numeric}>} $data */
    public function createFull(array $data, int $actorId): StockAdjustment
    {
        $warehouseId = $this->decryptId($data['warehouse_encrypted_id'], 'warehouse_encrypted_id');
        $type = StockAdjustmentType::from($data['type']);

        return $this->repository->withLockedTrackedProductsForAdjustment(function (Collection $products) use ($data, $actorId, $warehouseId, $type): StockAdjustment {
            if (! $this->repository->stockWarehouseIsActive($warehouseId)) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
            }
            if ($products->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Aucun produit avec un suivi de stock actif.']);
            }
            $submitted = collect($data['items'])->keyBy(fn (array $item): int => $this->decryptId($item['product_encrypted_id'], 'items'));
            if ($submitted->isEmpty() || $submitted->count() !== count($data['items']) || $submitted->keys()->contains(fn (int $id): bool => ! $products->contains('id', $id))) {
                throw ValidationException::withMessages(['items' => 'Sélectionnez au moins un produit suivi en stock, sans doublon.']);
            }
            $selectedProducts = $products->whereIn('id', $submitted->keys());
            $stocks = $this->repository->inventoryStocks($warehouseId, $selectedProducts->pluck('id')->all());
            $items = $selectedProducts->map(function (Product $product) use ($submitted, $stocks, $type): array {
                $stock = $stocks->get($product->id);
                $before = $stock?->quantity ?? '0.000000';
                $after = $submitted->get($product->id)['quantity_after'];
                $this->requireQuantityChange($type, $before, $after);

                return ['product_id' => $product->id, 'quantity_before' => $before, 'quantity_after' => $after, 'unit_cost' => $stock?->average_cost ?? '0.00'];
            })->all();

            return $this->repository->createFullStockAdjustment([
                'reference' => 'ADJ-'.Str::ulid(), 'warehouse_id' => $warehouseId, 'type' => $type,
                'status' => StockAdjustmentStatus::DRAFT, 'adjustment_date' => $data['adjustment_date'],
                'reason' => $data['reason'], 'notes' => $data['notes'] ?? null, 'created_by' => $actorId,
            ], $items);
        });
    }

    /** @param array{adjustment_encrypted_id: string, action: string, items?: list<array{id: int, quantity_after: numeric}>, type?: string, adjustment_date?: string, reason?: string, notes?: ?string, cancellation_reason?: string} $data */
    public function updateFull(array $data, int $actorId): StockAdjustment
    {
        $adjustmentId = $this->decryptId($data['adjustment_encrypted_id'], 'adjustment_encrypted_id');

        return $this->repository->withLockedFullStockAdjustment($adjustmentId, function (StockAdjustment $adjustment) use ($data, $actorId): StockAdjustment {
            $action = $data['action'];
            if (($action === 'validate' && $adjustment->status === StockAdjustmentStatus::VALIDATED)
                || ($action === 'cancel' && $adjustment->status === StockAdjustmentStatus::CANCELLED)) {
                return $adjustment;
            }
            if ($action === 'cancel') {
                $this->cancel($adjustment, $data['cancellation_reason'], $actorId);
            } else {
                if (! $this->repository->stockWarehouseIsActive($adjustment->warehouse_id)) {
                    throw ValidationException::withMessages(['warehouse' => 'Cet entrepôt est indisponible pour l’ajustement.']);
                }
                $stocks = $this->repository->inventoryStocks($adjustment->warehouse_id, $adjustment->items->pluck('product_id')->all());
                match ($action) {
                    'edit', 'submit' => $this->saveFullDraft($adjustment, $stocks, $data),
                    'reopen' => $this->reopenFull($adjustment, $stocks),
                    'validate' => $this->applyFull($adjustment, $stocks, $actorId),
                };
            }
            $this->repository->saveFullStockAdjustment($adjustment);

            return $adjustment->loadCount('items');
        });
    }

    private function saveFullDraft(StockAdjustment $adjustment, Collection $stocks, array $data): void
    {
        $this->requireStatus($adjustment, StockAdjustmentStatus::DRAFT);
        $type = StockAdjustmentType::from($data['type']);
        $changes = collect($data['items'])->keyBy('id');
        if ($changes->count() !== $adjustment->items->count()) {
            throw ValidationException::withMessages(['items' => 'Toutes les lignes doivent être renseignées.']);
        }
        foreach ($adjustment->items as $item) {
            $stock = $stocks->get($item->product_id);
            $before = $stock?->quantity ?? '0.000000';
            $after = $changes->get($item->id)['quantity_after'] ?? null;
            if ($after === null) {
                throw ValidationException::withMessages(['items' => 'Une ligne de produit est manquante.']);
            }
            if ($data['action'] === 'submit' && $before !== $item->quantity_before) {
                throw new ConflictHttpException('Le stock a changé. Enregistrez le brouillon pour actualiser les quantités avant de soumettre.');
            }
            $this->requireQuantityChange($type, $before, $after);
            $item->fill(['quantity_before' => $before, 'quantity_after' => $after, 'unit_cost' => $stock?->average_cost ?? '0.00']);
        }
        $adjustment->fill(['type' => $type, 'adjustment_date' => $data['adjustment_date'], 'reason' => $data['reason'], 'notes' => $data['notes'] ?? null,
            'status' => $data['action'] === 'submit' ? StockAdjustmentStatus::PENDING_VALIDATION : StockAdjustmentStatus::DRAFT]);
    }

    private function reopenFull(StockAdjustment $adjustment, Collection $stocks): void
    {
        $this->requireStatus($adjustment, StockAdjustmentStatus::PENDING_VALIDATION);
        $adjustment->status = StockAdjustmentStatus::DRAFT;
        foreach ($adjustment->items as $item) {
            $stock = $stocks->get($item->product_id);
            $item->quantity_before = $stock?->quantity ?? '0.000000';
            $item->unit_cost = $stock?->average_cost ?? '0.00';
        }
    }

    private function applyFull(StockAdjustment $adjustment, Collection $stocks, int $actorId): void
    {
        $this->requireStatus($adjustment, StockAdjustmentStatus::PENDING_VALIDATION);
        foreach ($adjustment->items as $item) {
            $product = $item->product;
            if ($product->trashed() || ! $product->track_stock) {
                throw ValidationException::withMessages(['items' => 'Le produit '.$product->code.' ne peut plus être ajusté.']);
            }
            $item->setRelation('adjustment', $adjustment);
            $this->applyAdjustment($item, $stocks->get($item->product_id) ?? new Stock(['product_id' => $item->product_id, 'warehouse_id' => $adjustment->warehouse_id]), $actorId);
        }
    }

    /**
     * @param array{
     *     product_encrypted_id: string, adjustment_encrypted_id: string, action: string, type?: string,
     *     adjustment_date?: string, quantity_after?: numeric, reason?: string, notes?: ?string, cancellation_reason?: string
     * } $data
     */
    public function update(array $data, int $actorId): StockAdjustmentItem
    {
        $productId = $this->decryptId($data['product_encrypted_id'], 'product_encrypted_id');
        $adjustmentId = $this->decryptId($data['adjustment_encrypted_id'], 'adjustment_encrypted_id');

        return $this->repository->withLockedProduct($productId, function (Product $product) use ($data, $adjustmentId, $actorId): StockAdjustmentItem {
            $item = $this->repository->productStockAdjustmentItem($product, $adjustmentId);
            $adjustment = $item->adjustment;
            $action = $data['action'];

            if (! $adjustment->canBeManagedFromProduct()) {
                throw ValidationException::withMessages(['adjustment_encrypted_id' => 'Seuls les ajustements manuels de ce produit peuvent être modifiés depuis sa fiche.']);
            }

            if (($action === 'validate' && $adjustment->status === StockAdjustmentStatus::VALIDATED)
                || ($action === 'cancel' && $adjustment->status === StockAdjustmentStatus::CANCELLED)) {
                return $item;
            }

            if ($action === 'cancel') {
                $this->cancel($adjustment, $data['cancellation_reason'], $actorId);
            } else {
                $stock = $this->stockForAdjustment($product, $adjustment->warehouse_id);

                match ($action) {
                    'edit', 'submit' => $this->saveDraft($item, $stock, $data),
                    'reopen' => $this->reopen($item, $stock),
                    'validate' => $this->applyAdjustment($item, $stock, $actorId),
                };
            }

            $this->repository->saveProductStockAdjustment($item);

            return $item;
        });
    }

    public function recordInventoryAdjustment(StockInventoryItem $item, string $reason, ?string $notes): void
    {
        $inventory = $item->inventory;

        $this->repository->createProductStockAdjustment([
            'reference' => 'ADJ-'.Str::ulid(),
            'warehouse_id' => $inventory->warehouse_id,
            'stock_inventory_id' => $inventory->id,
            'type' => StockAdjustmentType::INVENTORY,
            'status' => StockAdjustmentStatus::VALIDATED,
            'adjustment_date' => $inventory->inventory_date,
            'reason' => $reason,
            'notes' => $notes,
            'created_by' => $inventory->validated_by,
            'validated_by' => $inventory->validated_by,
            'validated_at' => $inventory->validated_at,
        ], [
            'product_id' => $item->product_id,
            'stock_inventory_item_id' => $item->id,
            'quantity_before' => $item->expected_quantity,
            'quantity_after' => $item->counted_quantity,
            'unit_cost' => $item->unit_cost,
        ]);
    }

    /** @param array{action: string, type?: string, adjustment_date?: string, quantity_after?: numeric, reason?: string, notes?: ?string} $data */
    private function saveDraft(StockAdjustmentItem $item, Stock $stock, array $data): void
    {
        $adjustment = $item->adjustment;
        $this->requireStatus($adjustment, StockAdjustmentStatus::DRAFT);
        $type = StockAdjustmentType::from($data['type']);
        $before = $stock->quantity ?? '0.000000';
        $submitting = $data['action'] === 'submit';
        if ($submitting && $before !== $item->quantity_before) {
            throw new ConflictHttpException('Le stock a changé. Enregistrez le brouillon pour actualiser la quantité de référence avant de soumettre.');
        }

        $this->requireQuantityChange($type, $before, $data['quantity_after']);
        $item->fill([
            'quantity_before' => $before,
            'quantity_after' => $data['quantity_after'],
            'unit_cost' => $stock->average_cost ?? '0.00',
        ]);
        $adjustment->fill([
            'type' => $type,
            'adjustment_date' => $data['adjustment_date'],
            'reason' => $data['reason'],
            'notes' => $data['notes'] ?? null,
            'status' => $submitting ? StockAdjustmentStatus::PENDING_VALIDATION : StockAdjustmentStatus::DRAFT,
        ]);
    }

    private function reopen(StockAdjustmentItem $item, Stock $stock): void
    {
        $this->requireStatus($item->adjustment, StockAdjustmentStatus::PENDING_VALIDATION);
        $item->adjustment->status = StockAdjustmentStatus::DRAFT;
        $item->quantity_before = $stock->quantity ?? '0.000000';
        $item->unit_cost = $stock->average_cost ?? '0.00';
    }

    private function applyAdjustment(StockAdjustmentItem $item, Stock $stock, int $actorId): void
    {
        $adjustment = $item->adjustment;
        $this->requireStatus($adjustment, StockAdjustmentStatus::PENDING_VALIDATION);

        if (($stock->quantity ?? '0.000000') !== $item->quantity_before) {
            throw new ConflictHttpException('Le stock a changé depuis la soumission. Remettez l’ajustement en brouillon avant de le valider.');
        }

        $delta = $this->requireQuantityChange($adjustment->type, $item->quantity_before, $item->quantity_after);
        $notes = $adjustment->notes;
        if ($adjustment->type === StockAdjustmentType::DAMAGE) {
            $damaged = BigDecimal::of($stock->damaged_quantity ?? 0)->minus($delta);
            if ($damaged->isGreaterThan('999999999999.999999')) {
                throw ValidationException::withMessages(['quantity_after' => 'Le total du stock endommagé dépasse la quantité maximale autorisée.']);
            }

            $stock->damaged_quantity = (string) $damaged;
            $damageNote = 'Transfert de '.$delta->abs().' vers le stock endommagé.';
            $notes = $notes === null ? $damageNote : $notes."\n".$damageNote;
        }

        $movementType = match ($adjustment->type) {
            StockAdjustmentType::DAMAGE => StockMovementType::DAMAGE,
            StockAdjustmentType::LOSS => StockMovementType::LOSS,
            default => StockMovementType::CORRECTION,
        };
        $validatedAt = now();
        $stock->quantity = $item->quantity_after;
        $stock->last_movement_at = $validatedAt;

        $this->repository->saveProductStock($stock, [
            'type' => $movementType->value,
            'quantity_delta' => (string) $delta,
            'quantity_before' => $item->quantity_before,
            'quantity_after' => $item->quantity_after,
            'unit_cost' => $item->unit_cost,
            'document_reference' => $adjustment->reference,
            'reason' => $adjustment->reason,
            'notes' => $notes,
            'created_by' => $actorId,
            'occurred_at' => $validatedAt,
        ]);

        $adjustment->status = StockAdjustmentStatus::VALIDATED;
        $adjustment->validated_by = $actorId;
        $adjustment->validated_at = $validatedAt;
    }

    private function cancel(StockAdjustment $adjustment, string $reason, int $actorId): void
    {
        $this->requireStatus($adjustment, StockAdjustmentStatus::DRAFT, StockAdjustmentStatus::PENDING_VALIDATION);
        $adjustment->status = StockAdjustmentStatus::CANCELLED;
        $adjustment->cancelled_by = $actorId;
        $adjustment->cancelled_at = now();
        $adjustment->cancellation_reason = $reason;
    }

    private function requireStatus(StockAdjustment $adjustment, StockAdjustmentStatus ...$allowed): void
    {
        if (! in_array($adjustment->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Cette opération ne correspond pas à l’état actuel de l’ajustement.']);
        }
    }

    private function requireQuantityChange(StockAdjustmentType $type, string $before, string|int|float $after): BigDecimal
    {
        $delta = BigDecimal::of($after)->minus($before);
        if ($delta->isZero()) {
            throw ValidationException::withMessages(['quantity_after' => 'Renseignez une quantité après ajustement différente de la quantité actuelle.']);
        }

        if ($type !== StockAdjustmentType::CORRECTION && $delta->isPositive()) {
            throw ValidationException::withMessages(['quantity_after' => 'Une détérioration ou une perte doit diminuer le stock disponible.']);
        }

        return $delta;
    }

    private function stockForAdjustment(Product $product, int $warehouseId): Stock
    {
        if (! $product->track_stock) {
            throw ValidationException::withMessages(['product_encrypted_id' => 'Le suivi du stock est désactivé pour ce produit.']);
        }

        if (! $this->repository->stockWarehouseIsActive($warehouseId)) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Sélectionnez un entrepôt actif.']);
        }

        return $this->repository->productStockForWarehouse($product, $warehouseId);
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
