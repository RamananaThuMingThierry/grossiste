<?php

namespace App\Repositories;

use App\Enums\GoodsReceiptStatus;
use App\Enums\StockMovementType;
use App\Enums\SupplierReturnStatus;
use App\Interfaces\SupplierReturnManagementInterface;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Stock;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierReturnManagementRepository implements SupplierReturnManagementInterface
{
    public function paginateReturns(array $filters, int $perPage): LengthAwarePaginator
    {
        return SupplierReturn::query()
            ->with([
                'supplier:id,code,name',
                'goodsReceipt:id,purchase_order_id,reference',
                'goodsReceipt.purchaseOrder:id,currency',
                'warehouse:id,code,name',
                'createdBy:id,name',
                'verifiedBy:id,name',
            ])
            ->withCount('items')
            ->withSum('items', 'total_amount')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('goodsReceipt', fn (Builder $receipt): Builder => $receipt->where('reference', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function returnById(int $id): ?SupplierReturn
    {
        return SupplierReturn::query()
            ->with([
                'supplier:id,code,name',
                'goodsReceipt:id,purchase_order_id,reference',
                'goodsReceipt.purchaseOrder:id,currency',
                'warehouse:id,code,name',
                'createdBy:id,name',
                'verifiedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product',
                'items.goodsReceiptItem',
                'items.productUnit.unit',
            ])
            ->withCount('items')
            ->find($id);
    }

    public function lockReturnById(int $id): ?SupplierReturn
    {
        return SupplierReturn::query()->lockForUpdate()->find($id);
    }

    public function verifiedGoodsReceipts(): Collection
    {
        return GoodsReceipt::query()
            ->where('status', GoodsReceiptStatus::VERIFIED)
            ->with([
                'supplier:id,code,name',
                'warehouse:id,code,name',
                'purchaseOrder:id,currency',
                'items' => fn ($query) => $query->whereNotNull('product_id')->orderBy('id'),
                'items.product',
                'items.productUnit.unit',
                'items.supplierReturnItems' => fn ($query) => $query->whereHas(
                    'supplierReturn',
                    fn (Builder $returns): Builder => $returns->where('status', SupplierReturnStatus::Verified),
                ),
            ])
            ->orderByDesc('receipt_date')
            ->orderByDesc('id')
            ->get();
    }

    public function goodsReceiptForReturn(int $id, bool $lock = false): ?GoodsReceipt
    {
        $query = GoodsReceipt::query()->where('status', GoodsReceiptStatus::VERIFIED);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with(['supplier:id,code,name', 'warehouse:id,code,name'])->find($id);
    }

    public function goodsReceiptItemForReturn(int $receiptId, int $itemId, bool $lock = false): ?GoodsReceiptItem
    {
        $query = GoodsReceiptItem::query()
            ->where('goods_receipt_id', $receiptId)
            ->whereNotNull('product_id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with(['product', 'productUnit.unit'])->find($itemId);
    }

    public function verifiedReturnedBaseQuantity(int $receiptItemId): string
    {
        return (string) SupplierReturnItem::query()
            ->where('goods_receipt_item_id', $receiptItemId)
            ->whereHas('supplierReturn', fn (Builder $query): Builder => $query->where('status', SupplierReturnStatus::Verified))
            ->sum('base_quantity');
    }

    public function createReturn(array $attributes, array $items): SupplierReturn
    {
        return DB::transaction(function () use ($attributes, $items): SupplierReturn {
            $supplierReturn = SupplierReturn::query()->create($attributes);
            $supplierReturn->items()->createMany($items);

            return $this->returnById((int) $supplierReturn->id)
                ?? throw (new ModelNotFoundException)->setModel(SupplierReturn::class, $supplierReturn->id);
        });
    }

    public function updateReturn(SupplierReturn $supplierReturn, array $attributes, array $items): SupplierReturn
    {
        foreach ($supplierReturn->items()->get() as $item) {
            $item->delete();
        }

        $supplierReturn->fill($attributes)->save();
        $supplierReturn->items()->createMany($items);

        return $this->returnById((int) $supplierReturn->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierReturn::class, $supplierReturn->id);
    }

    public function saveReturn(SupplierReturn $supplierReturn): SupplierReturn
    {
        $supplierReturn->save();

        return $this->returnById((int) $supplierReturn->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierReturn::class, $supplierReturn->id);
    }

    public function lockStockForReturn(int $productId, int $warehouseId): ?Stock
    {
        return Stock::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();
    }

    public function postReturnItemToStock(SupplierReturnItem $item, Stock $stock, int $actorId, string $documentReference): void
    {
        $quantityBefore = (float) $stock->quantity;
        $returnedQuantity = (float) $item->base_quantity;
        $quantityAfter = $quantityBefore - $returnedQuantity;

        $stock->quantity = number_format($quantityAfter, 6, '.', '');
        $stock->last_movement_at = now();
        $stock->save();

        $stock->movements()->create([
            'reference' => 'STK-'.Str::ulid(),
            'type' => StockMovementType::SupplierReturn->value,
            'quantity_delta' => number_format(-$returnedQuantity, 6, '.', ''),
            'quantity_before' => number_format($quantityBefore, 6, '.', ''),
            'quantity_after' => number_format($quantityAfter, 6, '.', ''),
            'unit_cost' => number_format((float) $item->unit_cost / max((float) $item->conversion_factor, 0.000001), 2, '.', ''),
            'document_reference' => $documentReference,
            'reason' => $item->reason ?? 'Retour de produit au fournisseur.',
            'notes' => $item->notes,
            'created_by' => $actorId,
            'occurred_at' => now(),
        ]);
    }
}
