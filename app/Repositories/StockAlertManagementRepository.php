<?php

namespace App\Repositories;

use App\Enums\StockAlertSeverity;
use App\Enums\StockAlertType;
use App\Interfaces\StockAlertManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockAlertManagementRepository implements StockAlertManagementInterface
{
    public function paginateAlerts(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->filteredAlerts($filters)
            ->orderByRaw("CASE severity WHEN 'CRITICAL' THEN 1 WHEN 'WARNING' THEN 2 ELSE 3 END")
            ->orderBy('type')
            ->orderBy('product_name')
            ->paginate($perPage);
    }

    public function alertSummary(array $filters): array
    {
        $summary = DB::query()
            ->fromSub($this->filteredAlerts($filters), 'stock_alerts')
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
        return Warehouse::query()->where('is_active', true)->whereKey($warehouseId)->first(['id', 'code', 'name']);
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    /** @param array<string, int|string> $filters */
    private function filteredAlerts(array $filters): Builder
    {
        return DB::query()->fromSub($this->alertRows(), 'stock_alerts')
            ->when(isset($filters['warehouse_id']), fn (Builder $query): Builder => $query->where('warehouse_id', $filters['warehouse_id']))
            ->when(isset($filters['type']), fn (Builder $query): Builder => $query->where('type', $filters['type']))
            ->when(isset($filters['severity']), fn (Builder $query): Builder => $query->where('severity', $filters['severity']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $pattern = "%{$search}%";
                $query->where(fn (Builder $query): Builder => $query->where('product_code', 'like', $pattern)
                    ->orWhere('product_name', 'like', $pattern)
                    ->orWhere('warehouse_code', 'like', $pattern)
                    ->orWhere('warehouse_name', 'like', $pattern));
            });
    }

    private function alertRows(): Builder
    {
        $lowStock = $this->stockRows(StockAlertType::LOW_STOCK, StockAlertSeverity::WARNING, 'low')
            ->where('stocks.quantity', '>', 0)
            ->whereColumn('stocks.quantity', '<=', 'stocks.minimum_quantity');

        $outOfStock = $this->stockRows(StockAlertType::OUT_OF_STOCK, StockAlertSeverity::CRITICAL, 'out')
            ->where('stocks.quantity', '<=', 0);

        $overstock = $this->stockRows(StockAlertType::OVERSTOCK, StockAlertSeverity::INFO, 'over')
            ->whereNotNull('stocks.maximum_quantity')
            ->whereColumn('stocks.quantity', '>', 'stocks.maximum_quantity');

        $damagedStock = $this->stockRows(StockAlertType::DAMAGED_STOCK, StockAlertSeverity::WARNING, 'damaged')
            ->where('stocks.damaged_quantity', '>', 0);

        return $lowStock->unionAll($outOfStock)->unionAll($overstock)->unionAll($damagedStock);
    }

    private function stockRows(StockAlertType $type, StockAlertSeverity $severity, string $key): Builder
    {
        return DB::table('stocks')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('units', 'products.base_unit_id', '=', 'units.id')
            ->whereNull('products.deleted_at')
            ->where('products.track_stock', true)
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->selectRaw("CONCAT('{$key}-', stocks.id) AS alert_key")
            ->selectRaw("'{$type->value}' AS type, '{$severity->value}' AS severity")
            ->addSelect('stocks.id as stock_id', 'products.id as product_id', 'products.code as product_code', 'products.name as product_name', 'units.name as base_unit')
            ->addSelect('warehouses.id as warehouse_id', 'warehouses.code as warehouse_code', 'warehouses.name as warehouse_name')
            ->addSelect('stocks.quantity', 'stocks.damaged_quantity', 'stocks.minimum_quantity', 'stocks.maximum_quantity', 'stocks.updated_at as detected_at');
    }
}
