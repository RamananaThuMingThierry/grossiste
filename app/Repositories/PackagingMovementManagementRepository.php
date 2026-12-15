<?php

namespace App\Repositories;

use App\Interfaces\PackagingMovementManagementInterface;
use App\Models\PackagingMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PackagingMovementManagementRepository implements PackagingMovementManagementInterface
{
    public function paginateMovements(array $filters, int $perPage): LengthAwarePaginator
    {
        return PackagingMovement::query()
            ->with([
                'warehouse:id,code,name',
                'packaging:id,code,name,size',
                'createdBy:id,name,matricule',
            ])
            ->when(isset($filters['warehouse_id']), fn (Builder $query) => $query->where('warehouse_id', $filters['warehouse_id']))
            ->when(isset($filters['type']), fn (Builder $query) => $query->where('type', $filters['type']))
            ->when(isset($filters['condition']), fn (Builder $query) => $query->where('condition', $filters['condition']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('document_reference', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('packaging', function (Builder $packagingQuery) use ($search): void {
                            $packagingQuery->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('warehouse', function (Builder $warehouseQuery) use ($search): void {
                            $warehouseQuery->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('createdBy', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('matricule', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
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
}
