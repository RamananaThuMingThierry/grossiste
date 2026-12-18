<?php

namespace App\Repositories;

use App\Interfaces\StockReportManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockReportManagementRepository implements StockReportManagementInterface
{
    public function paginateStockRows(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->filteredStockRows($filters)
            ->orderBy('warehouse_name')
            ->orderBy('product_name')
            ->orderBy('product_id')
            ->paginate($perPage);
    }

    public function stockSummary(array $filters): array
    {
        $summary = DB::query()->fromSub($this->filteredStockRows($filters), 'stock_report')
            ->selectRaw('COUNT(*) AS stock_entries')
            ->selectRaw('COUNT(DISTINCT product_id) AS tracked_products')
            ->selectRaw('COALESCE(SUM(quantity), 0) AS available_quantity')
            ->selectRaw('COALESCE(SUM(damaged_quantity), 0) AS damaged_quantity')
            ->selectRaw('COALESCE(SUM(quantity * average_cost), 0) AS stock_value')
            ->selectRaw('COALESCE(SUM(movement_count), 0) AS movement_count')
            ->selectRaw('COALESCE(SUM(inbound_quantity), 0) AS inbound_quantity')
            ->selectRaw('COALESCE(SUM(outbound_quantity), 0) AS outbound_quantity')
            ->selectRaw('SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock')
            ->selectRaw('SUM(CASE WHEN quantity > 0 AND quantity <= minimum_quantity THEN 1 ELSE 0 END) AS low_stock')
            ->selectRaw('SUM(CASE WHEN maximum_quantity IS NOT NULL AND quantity > maximum_quantity THEN 1 ELSE 0 END) AS overstock')
            ->first();

        return [
            'stock_entries' => (int) $summary->stock_entries,
            'tracked_products' => (int) $summary->tracked_products,
            'available_quantity' => (float) $summary->available_quantity,
            'damaged_quantity' => (float) $summary->damaged_quantity,
            'stock_value' => (float) $summary->stock_value,
            'movement_count' => (int) $summary->movement_count,
            'inbound_quantity' => (float) $summary->inbound_quantity,
            'outbound_quantity' => (float) $summary->outbound_quantity,
            'out_of_stock' => (int) $summary->out_of_stock,
            'low_stock' => (int) $summary->low_stock,
            'overstock' => (int) $summary->overstock,
        ];
    }

    public function movementTimeline(array $filters): Collection
    {
        return $this->filteredMovements($filters)
            ->selectRaw('DATE(stock_movements.occurred_at) AS report_date')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_movements.quantity_delta > 0 THEN stock_movements.quantity_delta ELSE 0 END), 0) AS inbound_quantity')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_movements.quantity_delta < 0 THEN -stock_movements.quantity_delta ELSE 0 END), 0) AS outbound_quantity')
            ->selectRaw('COUNT(*) AS movement_count')
            ->groupByRaw('DATE(stock_movements.occurred_at)')
            ->orderBy('report_date')
            ->get();
    }

    public function warehouseSummary(array $filters): Collection
    {
        return DB::query()->fromSub($this->filteredStockRows($filters), 'stock_report')
            ->select('warehouse_id', 'warehouse_code', 'warehouse_name')
            ->selectRaw('SUM(quantity) AS available_quantity')
            ->selectRaw('SUM(damaged_quantity) AS damaged_quantity')
            ->selectRaw('SUM(quantity * average_cost) AS stock_value')
            ->selectRaw('COUNT(DISTINCT product_id) AS product_count')
            ->groupBy('warehouse_id', 'warehouse_code', 'warehouse_name')
            ->orderByDesc('available_quantity')
            ->get();
    }

    public function topProducts(array $filters, int $limit): Collection
    {
        return $this->filteredMovements($filters)
            ->select('products.id as product_id', 'products.code as product_code', 'products.name as product_name')
            ->selectRaw('SUM(ABS(stock_movements.quantity_delta)) AS quantity')
            ->selectRaw('COUNT(*) AS movement_count')
            ->groupBy('products.id', 'products.code', 'products.name')
            ->orderByDesc('quantity')
            ->orderBy('products.name')
            ->limit($limit)
            ->get();
    }

    public function inventorySummary(array $filters): array
    {
        $summary = DB::table('stock_inventory_items')
            ->join('stock_inventories', 'stock_inventory_items.stock_inventory_id', '=', 'stock_inventories.id')
            ->join('products', 'stock_inventory_items.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_inventories.warehouse_id', '=', 'warehouses.id')
            ->where('stock_inventories.status', 'VALIDATED')
            ->whereNull('products.deleted_at')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->when(isset($filters['warehouse_id']), fn (Builder $query): Builder => $query->where('stock_inventories.warehouse_id', $filters['warehouse_id']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('stock_inventories.inventory_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('stock_inventories.inventory_date', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.code', 'like', "%{$search}%")
                        ->orWhere('warehouses.name', 'like', "%{$search}%")
                        ->orWhere('warehouses.code', 'like', "%{$search}%");
                });
            })
            ->selectRaw('COUNT(DISTINCT stock_inventories.id) AS validated_inventories')
            ->selectRaw('COUNT(stock_inventory_items.id) AS counted_products')
            ->selectRaw('COALESCE(SUM(ABS(stock_inventory_items.counted_quantity - stock_inventory_items.expected_quantity)), 0) AS absolute_variance')
            ->first();

        return [
            'validated_inventories' => (int) $summary->validated_inventories,
            'counted_products' => (int) $summary->counted_products,
            'absolute_variance' => (float) $summary->absolute_variance,
        ];
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    /** @param array<string, int|string> $filters */
    private function filteredStockRows(array $filters): Builder
    {
        return DB::table('stocks')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('units', 'products.base_unit_id', '=', 'units.id')
            ->leftJoinSub($this->movementSummary($filters), 'movement_summary', function (Builder $join): void {
                $join->on('movement_summary.stock_id', '=', 'stocks.id');
            })
            ->where('products.track_stock', true)
            ->whereNull('products.deleted_at')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->when(isset($filters['warehouse_id']), fn (Builder $query): Builder => $query->where('stocks.warehouse_id', $filters['warehouse_id']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('products.code', 'like', "%{$search}%")
                        ->orWhere('products.name', 'like', "%{$search}%")
                        ->orWhere('warehouses.code', 'like', "%{$search}%")
                        ->orWhere('warehouses.name', 'like', "%{$search}%");
                });
            })
            ->select([
                'stocks.id as stock_id', 'products.id as product_id', 'products.code as product_code', 'products.name as product_name',
                'warehouses.id as warehouse_id', 'warehouses.code as warehouse_code', 'warehouses.name as warehouse_name', 'units.name as base_unit',
                'stocks.quantity', 'stocks.damaged_quantity', 'stocks.minimum_quantity', 'stocks.maximum_quantity', 'stocks.average_cost',
            ])
            ->selectRaw('COALESCE(movement_summary.inbound_quantity, 0) AS inbound_quantity')
            ->selectRaw('COALESCE(movement_summary.outbound_quantity, 0) AS outbound_quantity')
            ->selectRaw('COALESCE(movement_summary.movement_count, 0) AS movement_count')
            ->selectRaw('COALESCE(movement_summary.net_quantity, 0) AS net_quantity');
    }

    /** @param array<string, int|string> $filters */
    private function movementSummary(array $filters): Builder
    {
        return $this->filteredMovements($filters)
            ->select('stock_movements.stock_id')
            ->selectRaw('SUM(CASE WHEN stock_movements.quantity_delta > 0 THEN stock_movements.quantity_delta ELSE 0 END) AS inbound_quantity')
            ->selectRaw('SUM(CASE WHEN stock_movements.quantity_delta < 0 THEN -stock_movements.quantity_delta ELSE 0 END) AS outbound_quantity')
            ->selectRaw('SUM(stock_movements.quantity_delta) AS net_quantity')
            ->selectRaw('COUNT(*) AS movement_count')
            ->groupBy('stock_movements.stock_id');
    }

    /** @param array<string, int|string> $filters */
    private function filteredMovements(array $filters): Builder
    {
        return DB::table('stock_movements')
            ->join('stocks', 'stock_movements.stock_id', '=', 'stocks.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->where('products.track_stock', true)
            ->whereNull('products.deleted_at')
            ->whereNull('warehouses.deleted_at')
            ->where('warehouses.is_active', true)
            ->when(isset($filters['warehouse_id']), fn (Builder $query): Builder => $query->where('stocks.warehouse_id', $filters['warehouse_id']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('stock_movements.occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('stock_movements.occurred_at', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('products.code', 'like', "%{$search}%")
                        ->orWhere('products.name', 'like', "%{$search}%")
                        ->orWhere('warehouses.code', 'like', "%{$search}%")
                        ->orWhere('warehouses.name', 'like', "%{$search}%");
                });
            });
    }
}
