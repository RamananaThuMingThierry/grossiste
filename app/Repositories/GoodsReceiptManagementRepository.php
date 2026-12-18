<?php

namespace App\Repositories;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderLineType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Interfaces\GoodsReceiptManagementInterface;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GoodsReceiptManagementRepository implements GoodsReceiptManagementInterface
{
    public function paginateGoodsReceipts(array $filters, int $perPage): LengthAwarePaginator
    {
        return GoodsReceipt::query()
            ->with(['purchaseOrder:id,reference', 'supplier:id,code,name', 'warehouse:id,code,name', 'recordedBy:id,name', 'verifiedBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('delivery_note_reference', 'like', "%{$search}%")
                        ->orWhereHas('purchaseOrder', fn (Builder $order): Builder => $order->where('reference', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('receipt_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function goodsReceiptById(int $id): ?GoodsReceipt
    {
        return GoodsReceipt::query()
            ->with([
                'purchaseOrder:id,reference,status',
                'supplier:id,code,name',
                'warehouse:id,code,name',
                'recordedBy:id,name',
                'verifiedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.purchaseOrderItem',
            ])
            ->withCount('items')
            ->find($id);
    }

    public function lockGoodsReceiptById(int $id): ?GoodsReceipt
    {
        return GoodsReceipt::query()->lockForUpdate()->find($id);
    }

    public function availablePurchaseOrders(string $search): Collection
    {
        return PurchaseOrder::query()
            ->where('status', PurchaseOrderStatus::VALIDATED->value)
            ->whereHas('items', fn (Builder $query): Builder => $query->where('line_type', PurchaseOrderLineType::PRODUCT->value))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->with([
                'supplier:id,code,name',
                'warehouse:id,code,name',
                'items' => fn ($query) => $query->where('line_type', PurchaseOrderLineType::PRODUCT->value)->orderBy('id'),
                'items.product',
                'items.productUnit.unit',
                'items.goodsReceiptItems' => fn ($query) => $query->whereHas('goodsReceipt', fn (Builder $receipt): Builder => $receipt->where('status', GoodsReceiptStatus::VERIFIED->value)),
            ])
            ->orderByDesc('order_date')
            ->limit(50)
            ->get();
    }

    public function purchaseOrderForReceipt(int $id, bool $lock = false): ?PurchaseOrder
    {
        $query = PurchaseOrder::query()->where('status', PurchaseOrderStatus::VALIDATED->value);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with([
            'supplier:id,code,name',
            'warehouse:id,code,name',
            'items' => fn ($items) => $items->where('line_type', PurchaseOrderLineType::PRODUCT->value)->orderBy('id'),
            'items.product',
            'items.productUnit.unit',
        ])->find($id);
    }

    public function purchaseOrderItemForOrder(int $orderId, int $itemId, bool $lock = false): ?PurchaseOrderItem
    {
        $query = PurchaseOrderItem::query()
            ->where('purchase_order_id', $orderId)
            ->where('line_type', PurchaseOrderLineType::PRODUCT->value);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with(['product', 'productUnit.unit'])->find($itemId);
    }

    public function verifiedReceivedBaseQuantity(int $purchaseOrderItemId): string
    {
        $quantity = GoodsReceiptItem::query()
            ->where('purchase_order_item_id', $purchaseOrderItemId)
            ->whereHas('goodsReceipt', fn (Builder $query): Builder => $query->where('status', GoodsReceiptStatus::VERIFIED->value))
            ->sum('base_quantity');

        return (string) $quantity;
    }

    public function createGoodsReceipt(array $attributes, array $items): GoodsReceipt
    {
        return DB::transaction(function () use ($attributes, $items): GoodsReceipt {
            $goodsReceipt = GoodsReceipt::query()->create($attributes);
            $goodsReceipt->items()->createMany($items);

            return $this->goodsReceiptById((int) $goodsReceipt->id)
                ?? throw (new ModelNotFoundException)->setModel(GoodsReceipt::class, $goodsReceipt->id);
        });
    }

    public function updateGoodsReceipt(GoodsReceipt $goodsReceipt, array $attributes, array $items): GoodsReceipt
    {
        foreach ($goodsReceipt->items()->get() as $item) {
            $item->delete();
        }

        $goodsReceipt->fill($attributes)->save();
        $goodsReceipt->items()->createMany($items);

        return $this->goodsReceiptById((int) $goodsReceipt->id)
            ?? throw (new ModelNotFoundException)->setModel(GoodsReceipt::class, $goodsReceipt->id);
    }

    public function saveGoodsReceipt(GoodsReceipt $goodsReceipt): GoodsReceipt
    {
        $goodsReceipt->save();

        return $this->goodsReceiptById((int) $goodsReceipt->id)
            ?? throw (new ModelNotFoundException)->setModel(GoodsReceipt::class, $goodsReceipt->id);
    }

    public function postGoodsReceiptItemToStock(GoodsReceiptItem $item, int $warehouseId, int $actorId, string $documentReference): void
    {
        $product = Product::withTrashed()->lockForUpdate()->findOrFail($item->product_id);
        $stock = Stock::query()->lockForUpdate()->firstOrNew([
            'product_id' => $product->id,
            'warehouse_id' => $warehouseId,
        ]);

        $quantityBefore = (float) ($stock->quantity ?? 0);
        $damagedBefore = (float) ($stock->damaged_quantity ?? 0);
        $receivedBase = (float) $item->base_quantity;
        $damagedBase = (float) $item->damaged_base_quantity;
        $usableReceived = $receivedBase - $damagedBase;
        $quantityAfter = $quantityBefore + $usableReceived;
        $baseUnitCost = $item->unit_cost === null ? null : (float) $item->unit_cost / (float) $item->conversion_factor;

        if ($baseUnitCost !== null && $quantityAfter > 0 && $usableReceived > 0) {
            $stock->average_cost = number_format((($quantityBefore * (float) ($stock->average_cost ?? 0)) + ($usableReceived * $baseUnitCost)) / $quantityAfter, 2, '.', '');
        }

        $stock->quantity = number_format($quantityAfter, 6, '.', '');
        $stock->damaged_quantity = number_format($damagedBefore + $damagedBase, 6, '.', '');
        $stock->last_movement_at = now();
        $stock->save();
        $stock->movements()->create([
            'reference' => 'STK-'.Str::ulid(),
            'type' => StockMovementType::PURCHASE_RECEIPT->value,
            'quantity_delta' => number_format($usableReceived, 6, '.', ''),
            'quantity_before' => number_format($quantityBefore, 6, '.', ''),
            'quantity_after' => number_format($quantityAfter, 6, '.', ''),
            'unit_cost' => $baseUnitCost === null ? null : number_format($baseUnitCost, 2, '.', ''),
            'document_reference' => $documentReference,
            'reason' => 'Entrée de stock après vérification de la réception fournisseur.',
            'notes' => $damagedBase > 0 ? number_format($damagedBase, 6, '.', '').' unité(s) de base reçue(s) endommagée(s).' : null,
            'created_by' => $actorId,
            'occurred_at' => now(),
        ]);
    }

    public function activeProductById(int $id): ?Product
    {
        return Product::query()->where('is_active', true)->find($id);
    }
}
