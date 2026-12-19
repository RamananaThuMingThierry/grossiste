<?php

namespace App\Repositories;

use App\Interfaces\DeliveryNoteManagementInterface;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryNoteManagementRepository implements DeliveryNoteManagementInterface
{
    public function paginateDeliveryNotes(array $filters, int $perPage): LengthAwarePaginator
    {
        return DeliveryNote::query()
            ->with(['customer:id,code,name', 'warehouse:id,code,name', 'createdBy:id,name', 'validatedBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('delivery_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('delivery_date', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('external_reference', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $customerQuery): Builder => $customerQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function deliveryNoteById(int $id): ?DeliveryNote
    {
        return DeliveryNote::query()
            ->with([
                'customer:id,code,name',
                'warehouse:id,code,name',
                'createdBy:id,name',
                'validatedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product.productUnits.unit',
                'items.product.productUnits.price',
                'items.productUnit.unit',
            ])
            ->withCount('items')
            ->find($id);
    }

    public function lockDeliveryNoteById(int $id): ?DeliveryNote
    {
        return DeliveryNote::query()->lockForUpdate()->find($id);
    }

    public function activeCustomerById(int $id): ?Customer
    {
        return Customer::query()->where('is_active', true)->find($id);
    }

    public function activeWarehouseById(int $id): ?Warehouse
    {
        return Warehouse::query()->where('is_active', true)->find($id);
    }

    public function activeProductById(int $id): ?Product
    {
        return Product::query()->where('is_active', true)->find($id);
    }

    public function activeProductUnit(int $productId, int $unitId): ?ProductUnit
    {
        return ProductUnit::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->with('unit')
            ->find($unitId);
    }

    public function activeCustomers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function searchActiveProducts(string $search): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            })
            ->with([
                'productUnits' => fn ($query) => $query->where('is_active', true)->orderByDesc('is_default')->orderBy('sort_order'),
                'productUnits.unit',
                'productUnits.price',
            ])
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'code', 'name', 'reference']);
    }

    public function referenceExists(string $reference): bool
    {
        return DeliveryNote::query()->where('reference', $reference)->exists();
    }

    public function createDeliveryNote(array $attributes, array $items): DeliveryNote
    {
        return DB::transaction(function () use ($attributes, $items): DeliveryNote {
            $deliveryNote = DeliveryNote::query()->create($attributes);
            $deliveryNote->items()->createMany($items);

            return $this->deliveryNoteById((int) $deliveryNote->id)
                ?? throw (new ModelNotFoundException)->setModel(DeliveryNote::class, $deliveryNote->id);
        });
    }

    public function updateDeliveryNote(DeliveryNote $deliveryNote, array $attributes, array $items): DeliveryNote
    {
        return DB::transaction(function () use ($deliveryNote, $attributes, $items): DeliveryNote {
            $deliveryNote->items()->get()->each->delete();
            $deliveryNote->fill($attributes)->save();
            $deliveryNote->items()->createMany($items);

            return $this->deliveryNoteById((int) $deliveryNote->id)
                ?? throw (new ModelNotFoundException)->setModel(DeliveryNote::class, $deliveryNote->id);
        });
    }

    public function updateDeliveryNoteStatus(DeliveryNote $deliveryNote, array $attributes): DeliveryNote
    {
        $deliveryNote->fill($attributes)->save();

        return $this->deliveryNoteById((int) $deliveryNote->id)
            ?? throw (new ModelNotFoundException)->setModel(DeliveryNote::class, $deliveryNote->id);
    }
}
