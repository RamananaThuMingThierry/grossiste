<?php

namespace App\Repositories;

use App\Enums\CustomerReturnStatus;
use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Interfaces\CustomerReturnManagementInterface;
use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerReturnManagementRepository implements CustomerReturnManagementInterface
{
    public function paginateReturns(array $filters, int $perPage): LengthAwarePaginator
    {
        return CustomerReturn::query()
            ->with(['customer:id,code,name', 'deliveryNote:id,reference', 'warehouse:id,code,name', 'createdBy:id,name', 'verifiedBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('return_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('return_date', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(fn (Builder $nested): Builder => $nested->where('reference', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $customer): Builder => $customer->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('deliveryNote', fn (Builder $note): Builder => $note->where('reference', 'like', "%{$search}%")));
            })
            ->orderByDesc('return_date')->orderByDesc('id')->paginate($perPage);
    }

    public function returnById(int $id): ?CustomerReturn
    {
        return CustomerReturn::query()->with([
            'customer:id,code,name', 'deliveryNote:id,reference', 'warehouse:id,code,name', 'createdBy:id,name',
            'verifiedBy:id,name', 'items' => fn ($query) => $query->orderBy('id'), 'items.deliveryNoteItem',
            'items.deliveryNoteItem.product',
        ])->withCount('items')->find($id);
    }

    public function lockReturnById(int $id): ?CustomerReturn
    {
        return CustomerReturn::query()->lockForUpdate()->find($id);
    }

    public function validatedDeliveryNotes(): Collection
    {
        return DeliveryNote::query()->where('status', DocumentStatus::VALIDATED)
            ->with([
                'customer:id,code,name', 'warehouse:id,code,name',
                'items' => fn ($query) => $query->where('line_type', 'PRODUCT')->whereNotNull('product_id')->orderBy('id'),
                'items.product', 'items.productUnit.unit',
                'items.customerReturnItems' => fn ($query) => $query->whereHas('customerReturn', fn (Builder $returns): Builder => $returns->where('status', CustomerReturnStatus::Verified)),
            ])->orderByDesc('delivery_date')->orderByDesc('id')->get();
    }

    public function deliveryNoteForReturn(int $id, bool $lock = false): ?DeliveryNote
    {
        $query = DeliveryNote::query()->where('status', DocumentStatus::VALIDATED);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with(['customer:id,code,name', 'warehouse:id,code,name'])->find($id);
    }

    public function deliveryNoteItemForReturn(int $noteId, int $itemId, bool $lock = false): ?DeliveryNoteItem
    {
        $query = DeliveryNoteItem::query()->where('delivery_note_id', $noteId)->where('line_type', 'PRODUCT')->whereNotNull('product_id');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with(['product', 'productUnit.unit'])->find($itemId);
    }

    public function returnedQuantity(int $itemId): string
    {
        return (string) CustomerReturnItem::query()->where('delivery_note_item_id', $itemId)
            ->whereHas('customerReturn', fn (Builder $query): Builder => $query->where('status', CustomerReturnStatus::Verified))
            ->sum('document_quantity');
    }

    public function createReturn(array $attributes, array $items): CustomerReturn
    {
        return DB::transaction(function () use ($attributes, $items): CustomerReturn {
            $customerReturn = CustomerReturn::query()->create($attributes);
            $customerReturn->items()->createMany($items);

            return $this->returnById((int) $customerReturn->id) ?? throw (new ModelNotFoundException)->setModel(CustomerReturn::class, $customerReturn->id);
        });
    }

    public function updateReturn(CustomerReturn $customerReturn, array $attributes, array $items): CustomerReturn
    {
        foreach ($customerReturn->items()->get() as $item) {
            $item->delete();
        }
        $customerReturn->fill($attributes)->save();
        $customerReturn->items()->createMany($items);

        return $this->returnById((int) $customerReturn->id) ?? throw (new ModelNotFoundException)->setModel(CustomerReturn::class, $customerReturn->id);
    }

    public function saveReturn(CustomerReturn $customerReturn): CustomerReturn
    {
        $customerReturn->save();

        return $this->returnById((int) $customerReturn->id) ?? throw (new ModelNotFoundException)->setModel(CustomerReturn::class, $customerReturn->id);
    }

    public function lockStockForReturn(int $productId, int $warehouseId): ?Stock
    {
        return Stock::query()->where('product_id', $productId)->where('warehouse_id', $warehouseId)->lockForUpdate()->first();
    }

    public function postReturnItemToStock(CustomerReturnItem $item, DeliveryNoteItem $sourceItem, Stock $stock, int $actorId, string $reference): void
    {
        $quantityBefore = (float) $stock->quantity;
        $quantity = (float) $item->document_quantity * (float) ($sourceItem->conversion_factor ?: 1);
        $quantityAfter = $quantityBefore + $quantity;
        $stock->quantity = number_format($quantityAfter, 6, '.', '');
        $stock->last_movement_at = now();
        $stock->save();
        $stock->movements()->create([
            'reference' => 'STK-'.Str::ulid(), 'type' => StockMovementType::CustomerReturn->value,
            'quantity_delta' => number_format($quantity, 6, '.', ''), 'quantity_before' => number_format($quantityBefore, 6, '.', ''),
            'quantity_after' => number_format($quantityAfter, 6, '.', ''), 'unit_cost' => '0.00', 'document_reference' => $reference,
            'reason' => $item->reason ?? 'Retour client.', 'notes' => $item->observations, 'created_by' => $actorId, 'occurred_at' => now(),
        ]);
    }
}
