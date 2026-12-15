<?php

namespace App\Repositories;

use App\Interfaces\PackagingAlertManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PackagingAlertManagementRepository implements PackagingAlertManagementInterface
{
    public function paginateAlerts(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->filteredAlerts($filters)
            ->orderByRaw("CASE severity WHEN 'CRITICAL' THEN 1 WHEN 'WARNING' THEN 2 ELSE 3 END")
            ->orderBy('type')
            ->orderBy('packaging_name')
            ->paginate($perPage);
    }

    public function alertSummary(array $filters): array
    {
        $summary = DB::query()
            ->fromSub($this->filteredAlerts($filters), 'packaging_alerts')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN severity = 'CRITICAL' THEN 1 ELSE 0 END) AS critical")
            ->selectRaw("SUM(CASE WHEN severity = 'WARNING' THEN 1 ELSE 0 END) AS warning")
            ->selectRaw("SUM(CASE WHEN severity = 'INFO' THEN 1 ELSE 0 END) AS info")
            ->first();

        return [
            'total' => (int) $summary->total,
            'critical' => (int) $summary->critical,
            'warning' => (int) $summary->warning,
            'info' => (int) $summary->info,
        ];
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
    private function filteredAlerts(array $filters): Builder
    {
        return DB::query()
            ->fromSub($this->alertRows(), 'packaging_alerts')
            ->when(isset($filters['warehouse_id']), fn (Builder $query) => $query->where('warehouse_id', $filters['warehouse_id']))
            ->when(isset($filters['type']), fn (Builder $query) => $query->where('type', $filters['type']))
            ->when(isset($filters['severity']), fn (Builder $query) => $query->where('severity', $filters['severity']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('packaging_code', 'like', "%{$search}%")
                        ->orWhere('packaging_name', 'like', "%{$search}%")
                        ->orWhere('warehouse_code', 'like', "%{$search}%")
                        ->orWhere('warehouse_name', 'like', "%{$search}%");
                });
            });
    }

    private function alertRows(): Builder
    {
        $stockJoins = static fn (): Builder => DB::table('packaging_stocks')
            ->join('warehouses', 'packaging_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('packagings', 'packaging_stocks.packaging_id', '=', 'packagings.id')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true);

        $lowStock = $stockJoins()
            ->selectRaw("CONCAT('low-', packaging_stocks.id) AS alert_key")
            ->selectRaw("'LOW_STOCK' AS type, 'WARNING' AS severity")
            ->addSelect('packagings.id as packaging_id', 'packagings.code as packaging_code', 'packagings.name as packaging_name', 'packagings.size as packaging_size')
            ->addSelect('warehouses.id as warehouse_id', 'warehouses.code as warehouse_code', 'warehouses.name as warehouse_name')
            ->addSelect('packaging_stocks.full_quantity', 'packaging_stocks.empty_quantity', 'packaging_stocks.damaged_quantity', 'packaging_stocks.minimum_quantity')
            ->selectRaw('NULL AS deposit_amount')
            ->whereRaw('(packaging_stocks.full_quantity + packaging_stocks.empty_quantity) <= packaging_stocks.minimum_quantity');

        $damagedStock = $stockJoins()
            ->selectRaw("CONCAT('damaged-', packaging_stocks.id) AS alert_key")
            ->selectRaw("'DAMAGED_STOCK' AS type, 'WARNING' AS severity")
            ->addSelect('packagings.id as packaging_id', 'packagings.code as packaging_code', 'packagings.name as packaging_name', 'packagings.size as packaging_size')
            ->addSelect('warehouses.id as warehouse_id', 'warehouses.code as warehouse_code', 'warehouses.name as warehouse_name')
            ->addSelect('packaging_stocks.full_quantity', 'packaging_stocks.empty_quantity', 'packaging_stocks.damaged_quantity', 'packaging_stocks.minimum_quantity')
            ->selectRaw('NULL AS deposit_amount')
            ->where('packaging_stocks.damaged_quantity', '>', 0);

        $depositIssues = DB::table('packagings')
            ->whereNull('packagings.deleted_at')
            ->where('packagings.is_active', true)
            ->where(function (Builder $query): void {
                $query->where(fn (Builder $query) => $query->where('is_deposit_required', true)->where('deposit_amount', '<=', 0))
                    ->orWhere(fn (Builder $query) => $query->where('is_deposit_required', false)->where('deposit_amount', '>', 0));
            })
            ->selectRaw("CONCAT('deposit-', packagings.id) AS alert_key")
            ->selectRaw("CASE WHEN packagings.is_deposit_required = 1 THEN 'DEPOSIT_MISSING' ELSE 'DEPOSIT_UNEXPECTED' END AS type")
            ->selectRaw("CASE WHEN packagings.is_deposit_required = 1 THEN 'CRITICAL' ELSE 'WARNING' END AS severity")
            ->addSelect('packagings.id as packaging_id', 'packagings.code as packaging_code', 'packagings.name as packaging_name', 'packagings.size as packaging_size')
            ->selectRaw('NULL AS warehouse_id, NULL AS warehouse_code, NULL AS warehouse_name')
            ->selectRaw('NULL AS full_quantity, NULL AS empty_quantity, NULL AS damaged_quantity, NULL AS minimum_quantity')
            ->addSelect('packagings.deposit_amount');

        return $lowStock->unionAll($damagedStock)->unionAll($depositIssues);
    }
}
