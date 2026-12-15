<?php

namespace App\Repositories;

use App\Interfaces\PackagingStockManagementInterface;
use App\Models\PackagingStock;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PackagingStockManagementRepository implements PackagingStockManagementInterface
{
    public function paginateStocks(array $filters, int $perPage): LengthAwarePaginator
    {
        return PackagingStock::query()
            ->with([
                'warehouse:id,code,name',
                'packaging:id,code,name,size,material',
            ])
            ->join('warehouses', 'packaging_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_stocks.packaging_id', '=', 'packagings.id')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true)
            ->when(isset($filters['warehouse_id']), fn (Builder $query) => $query->where('packaging_stocks.warehouse_id', $filters['warehouse_id']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('packagings.code', 'like', "%{$search}%")
                        ->orWhere('packagings.name', 'like', "%{$search}%")
                        ->orWhere('packagings.size', 'like', "%{$search}%")
                        ->orWhere('warehouses.code', 'like', "%{$search}%")
                        ->orWhere('warehouses.name', 'like', "%{$search}%");
                });
            })
            ->select('packaging_stocks.*')
            ->orderBy('warehouses.name')
            ->orderBy('packagings.name')
            ->orderBy('packaging_stocks.id')
            ->paginate($perPage);
    }

    public function activeWarehouseExists(int $warehouseId): bool
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->whereKey($warehouseId)
            ->exists();
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function stockSummary(?int $warehouseId): array
    {
        $summary = PackagingStock::query()
            ->join('warehouses', 'packaging_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_stocks.packaging_id', '=', 'packagings.id')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true)
            ->when($warehouseId !== null, fn (Builder $query) => $query->where('packaging_stocks.warehouse_id', $warehouseId))
            ->selectRaw('COALESCE(SUM(packaging_stocks.full_quantity), 0) AS full_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.empty_quantity), 0) AS empty_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.damaged_quantity), 0) AS damaged_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN packaging_stocks.full_quantity + packaging_stocks.empty_quantity <= packaging_stocks.minimum_quantity THEN 1 ELSE 0 END), 0) AS low_stock')
            ->first();

        return [
            'full' => (int) $summary->full_total,
            'empty' => (int) $summary->empty_total,
            'damaged' => (int) $summary->damaged_total,
            'low_stock' => (int) $summary->low_stock,
        ];
    }
}
