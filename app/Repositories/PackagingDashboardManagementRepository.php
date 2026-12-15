<?php

namespace App\Repositories;

use App\Enums\PackagingMovementType;
use App\Interfaces\PackagingDashboardManagementInterface;
use App\Models\Warehouse;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PackagingDashboardManagementRepository implements PackagingDashboardManagementInterface
{
    public function summary(?int $warehouseId): array
    {
        $summary = $this->stockRows($warehouseId)
            ->selectRaw('COUNT(*) AS packagings')
            ->selectRaw('COALESCE(SUM(packaging_stocks.full_quantity), 0) AS full_quantity_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.empty_quantity), 0) AS empty_quantity_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.damaged_quantity), 0) AS damaged_quantity_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN packaging_stocks.full_quantity + packaging_stocks.empty_quantity <= packaging_stocks.minimum_quantity THEN 1 ELSE 0 END), 0) AS low_stock')
            ->first();

        return [
            'packagings' => (int) $summary->packagings,
            'full' => (int) $summary->full_quantity_total,
            'empty' => (int) $summary->empty_quantity_total,
            'damaged' => (int) $summary->damaged_quantity_total,
            'low_stock' => (int) $summary->low_stock,
        ];
    }

    public function warehouseSummaries(?int $warehouseId): Collection
    {
        return $this->stockRows($warehouseId)
            ->select([
                'warehouses.id',
                'warehouses.code',
                'warehouses.name',
            ])
            ->selectRaw('COUNT(*) AS references_count')
            ->selectRaw('COALESCE(SUM(packaging_stocks.full_quantity), 0) AS full_quantity_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.empty_quantity), 0) AS empty_quantity_total')
            ->selectRaw('COALESCE(SUM(packaging_stocks.damaged_quantity), 0) AS damaged_quantity_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN packaging_stocks.full_quantity + packaging_stocks.empty_quantity <= packaging_stocks.minimum_quantity THEN 1 ELSE 0 END), 0) AS low_stock')
            ->groupBy('warehouses.id', 'warehouses.code', 'warehouses.name')
            ->orderBy('warehouses.name')
            ->get();
    }

    public function movementTrend(?int $warehouseId): Collection
    {
        return DB::table('packaging_movements')
            ->where('occurred_at', '>=', now()->subDays(6)->startOfDay())
            ->when($warehouseId !== null, fn (Builder $query) => $query->where('warehouse_id', $warehouseId))
            ->selectRaw('DATE(occurred_at) AS movement_date')
            ->selectRaw('SUM(CASE WHEN type IN (?, ?) THEN quantity ELSE 0 END) AS inbound', [
                PackagingMovementType::OPENING_BALANCE->value,
                PackagingMovementType::INVENTORY_GAIN->value,
            ])
            ->selectRaw('SUM(CASE WHEN type IN (?, ?) THEN quantity ELSE 0 END) AS losses', [
                PackagingMovementType::LOSS->value,
                PackagingMovementType::INVENTORY_LOSS->value,
            ])
            ->selectRaw('SUM(CASE WHEN type = ? THEN quantity ELSE 0 END) AS damages', [PackagingMovementType::DAMAGE->value])
            ->selectRaw('COUNT(*) AS movement_count')
            ->groupByRaw('DATE(occurred_at)')
            ->orderBy('movement_date')
            ->get();
    }

    public function recentMovements(?int $warehouseId): Collection
    {
        return DB::table('packaging_movements')
            ->join('warehouses', 'packaging_movements.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_movements.packaging_id', '=', 'packagings.id')
            ->leftJoin('users', 'packaging_movements.created_by', '=', 'users.id')
            ->when($warehouseId !== null, fn (Builder $query) => $query->where('packaging_movements.warehouse_id', $warehouseId))
            ->orderByDesc('packaging_movements.occurred_at')
            ->orderByDesc('packaging_movements.id')
            ->limit(8)
            ->get([
                'packaging_movements.reference',
                'packaging_movements.type',
                'packaging_movements.quantity',
                'packaging_movements.occurred_at',
                'warehouses.name AS warehouse_name',
                'packagings.name AS packaging_name',
                'users.name AS created_by_name',
            ]);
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

    private function stockRows(?int $warehouseId): Builder
    {
        return DB::table('packaging_stocks')
            ->join('warehouses', 'packaging_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_stocks.packaging_id', '=', 'packagings.id')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true)
            ->when($warehouseId !== null, fn (Builder $query) => $query->where('packaging_stocks.warehouse_id', $warehouseId));
    }
}
