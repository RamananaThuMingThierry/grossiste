<?php

namespace App\Repositories;

use App\Enums\PackagingMovementType;
use App\Interfaces\PackagingReportManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class PackagingReportManagementRepository implements PackagingReportManagementInterface
{
    public function paginateRows(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->filteredRows($filters)
            ->orderBy('warehouses.name')
            ->orderBy('packagings.name')
            ->orderBy('packagings.id')
            ->paginate($perPage);
    }

    public function summary(array $filters): array
    {
        $summary = DB::query()
            ->fromSub($this->filteredRows($filters), 'packaging_report')
            ->selectRaw('COUNT(*) AS packagings')
            ->selectRaw('COALESCE(SUM(full_quantity + empty_quantity + damaged_quantity), 0) AS current_stock')
            ->selectRaw('COALESCE(SUM(inbound_quantity), 0) AS inbound')
            ->selectRaw('COALESCE(SUM(loss_quantity), 0) AS losses')
            ->selectRaw('COALESCE(SUM(damage_movement_quantity), 0) AS damaged')
            ->selectRaw('COALESCE(SUM(correction_quantity), 0) AS corrections')
            ->first();

        return [
            'packagings' => (int) $summary->packagings,
            'current_stock' => (int) $summary->current_stock,
            'inbound' => (int) $summary->inbound,
            'losses' => (int) $summary->losses,
            'damaged' => (int) $summary->damaged,
            'corrections' => (int) $summary->corrections,
        ];
    }

    public function exportRows(array $filters): LazyCollection
    {
        return $this->filteredRows($filters)
            ->orderBy('warehouses.name')
            ->orderBy('packagings.name')
            ->orderBy('packagings.id')
            ->cursor();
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

    /** @param array<string, int|string> $filters */
    private function filteredRows(array $filters): Builder
    {
        return DB::table('packaging_stocks')
            ->join('warehouses', 'packaging_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_stocks.packaging_id', '=', 'packagings.id')
            ->leftJoinSub($this->movementSummary($filters), 'movement_summary', function (Builder $join): void {
                $join->on('movement_summary.warehouse_id', '=', 'packaging_stocks.warehouse_id')
                    ->on('movement_summary.packaging_id', '=', 'packaging_stocks.packaging_id');
            })
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true)
            ->when(isset($filters['warehouse_id']), fn (Builder $query) => $query->where('packaging_stocks.warehouse_id', $filters['warehouse_id']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('packagings.code', 'like', "%{$search}%")
                        ->orWhere('packagings.name', 'like', "%{$search}%")
                        ->orWhere('warehouses.code', 'like', "%{$search}%")
                        ->orWhere('warehouses.name', 'like', "%{$search}%");
                });
            })
            ->select([
                'packaging_stocks.warehouse_id',
                'warehouses.code as warehouse_code',
                'warehouses.name as warehouse_name',
                'packaging_stocks.packaging_id',
                'packagings.code as packaging_code',
                'packagings.name as packaging_name',
                'packagings.size as packaging_size',
                'packagings.deposit_amount',
                'packaging_stocks.full_quantity',
                'packaging_stocks.empty_quantity',
                'packaging_stocks.damaged_quantity',
                'packaging_stocks.minimum_quantity',
            ])
            ->selectRaw('COALESCE(movement_summary.inbound_quantity, 0) AS inbound_quantity')
            ->selectRaw('COALESCE(movement_summary.loss_quantity, 0) AS loss_quantity')
            ->selectRaw('COALESCE(movement_summary.damage_movement_quantity, 0) AS damage_movement_quantity')
            ->selectRaw('COALESCE(movement_summary.correction_quantity, 0) AS correction_quantity')
            ->selectRaw('COALESCE(movement_summary.movement_count, 0) AS movement_count');
    }

    /** @param array<string, int|string> $filters */
    private function movementSummary(array $filters): Builder
    {
        return DB::table('packaging_movements')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->select('warehouse_id', 'packaging_id')
            ->selectRaw(
                'SUM(CASE WHEN type IN (?, ?) THEN quantity ELSE 0 END) AS inbound_quantity',
                [PackagingMovementType::OPENING_BALANCE->value, PackagingMovementType::INVENTORY_GAIN->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type IN (?, ?) THEN quantity ELSE 0 END) AS loss_quantity',
                [PackagingMovementType::LOSS->value, PackagingMovementType::INVENTORY_LOSS->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? THEN quantity ELSE 0 END) AS damage_movement_quantity',
                [PackagingMovementType::DAMAGE->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? THEN quantity ELSE 0 END) AS correction_quantity',
                [PackagingMovementType::CORRECTION->value],
            )
            ->selectRaw('COUNT(*) AS movement_count')
            ->groupBy('warehouse_id', 'packaging_id');
    }
}
