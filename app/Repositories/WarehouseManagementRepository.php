<?php

namespace App\Repositories;

use App\Interfaces\WarehouseManagementInterface;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WarehouseManagementRepository implements WarehouseManagementInterface
{
    public function paginateWarehouses(
        string $search,
        ?bool $isActive,
        bool $trashed,
        string $sortBy,
        string $sortDirection,
        int $perPage,
    ): LengthAwarePaginator {
        return Warehouse::query()
            ->withCount('users')
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->when($isActive !== null, fn (Builder $query) => $query->where('is_active', $isActive))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($sortBy, $sortDirection)
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function codeExists(string $code, ?int $ignoreWarehouseId = null): bool
    {
        return Warehouse::withTrashed()
            ->where('code', $code)
            ->when($ignoreWarehouseId !== null, fn (Builder $query) => $query->where('id', '!=', $ignoreWarehouseId))
            ->exists();
    }

    public function warehouseById(int $id, bool $withTrashed = false): ?Warehouse
    {
        $query = Warehouse::query();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function assignedUsers(Warehouse $warehouse): Collection
    {
        return $warehouse->users()
            ->leftJoin('users as assigners', 'warehouse_users.assigned_by', '=', 'assigners.id')
            ->addSelect(['users.*', 'assigners.name as assigned_by_name'])
            ->orderBy('users.name')
            ->get();
    }

    public function createWarehouse(array $attributes): Warehouse
    {
        return DB::transaction(function () use ($attributes): Warehouse {
            if ($attributes['is_main']) {
                $this->unsetOtherMainWarehouses();
            }

            return Warehouse::query()->create($attributes)->loadCount('users');
        });
    }

    public function updateWarehouse(Warehouse $warehouse, array $attributes): Warehouse
    {
        return DB::transaction(function () use ($warehouse, $attributes): Warehouse {
            if ($attributes['is_main']) {
                $this->unsetOtherMainWarehouses($warehouse->id);
            }

            $warehouse->fill($attributes)->save();

            return $warehouse->refresh()->loadCount('users');
        });
    }

    public function deleteWarehouse(Warehouse $warehouse): void
    {
        $warehouse->delete();
    }

    public function restoreWarehouse(Warehouse $warehouse): Warehouse
    {
        return DB::transaction(function () use ($warehouse): Warehouse {
            if ($warehouse->is_main) {
                $this->unsetOtherMainWarehouses($warehouse->id);
            }

            $warehouse->restore();

            return $warehouse->refresh()->loadCount('users');
        });
    }

    public function activeUsers(): Collection
    {
        return User::query()
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();
    }

    public function activeUserIds(array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return User::query()
            ->where('status', 'ACTIVE')
            ->whereIn('id', $userIds)
            ->pluck('id');
    }

    public function activeAssignedUserIds(Warehouse $warehouse): Collection
    {
        return $warehouse->users()
            ->where('users.status', 'ACTIVE')
            ->orderBy('users.name')
            ->pluck('users.id');
    }

    public function syncUsers(Warehouse $warehouse, array $userIds, int $assignedBy): void
    {
        DB::transaction(function () use ($warehouse, $userIds, $assignedBy): void {
            $assignments = WarehouseUser::query()
                ->where('warehouse_id', $warehouse->id)
                ->get()
                ->keyBy('user_id');

            foreach ($userIds as $userId) {
                $assignment = $assignments->get($userId) ?? new WarehouseUser([
                    'warehouse_id' => $warehouse->id,
                    'user_id' => $userId,
                ]);
                $assignment->fill([
                    'is_default' => $assignment->is_default ?? false,
                    'is_active' => true,
                    'assigned_by' => $assignedBy,
                ])->save();
            }

            $assignments
                ->reject(fn (WarehouseUser $assignment): bool => in_array($assignment->user_id, $userIds, true))
                ->each(fn (WarehouseUser $assignment) => $assignment->delete());
        });
    }

    public function userIsAssigned(Warehouse $warehouse, int $userId): bool
    {
        return $warehouse->users()->whereKey($userId)->exists();
    }

    public function removeUser(Warehouse $warehouse, int $userId): void
    {
        WarehouseUser::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('user_id', $userId)
            ->firstOrFail()
            ->delete();
    }

    private function unsetOtherMainWarehouses(?int $exceptWarehouseId = null): void
    {
        Warehouse::query()
            ->where('is_main', true)
            ->when($exceptWarehouseId !== null, fn (Builder $query) => $query->whereKeyNot($exceptWarehouseId))
            ->get()
            ->each(function (Warehouse $warehouse): void {
                $warehouse->fill(['is_main' => false])->save();
            });
    }
}
