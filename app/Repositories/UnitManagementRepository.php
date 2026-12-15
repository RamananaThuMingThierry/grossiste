<?php

namespace App\Repositories;

use App\Interfaces\UnitManagementInterface;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UnitManagementRepository implements UnitManagementInterface
{
    public function paginateUnits(array $filters, int $perPage): LengthAwarePaginator
    {
        return Unit::query()
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('symbol', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function unitById(int $id, bool $withTrashed = false): ?Unit
    {
        $query = Unit::query();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Unit::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createUnit(array $attributes): Unit
    {
        return Unit::query()->create($attributes);
    }

    public function updateUnit(Unit $unit, array $attributes): Unit
    {
        $unit->fill($attributes)->save();

        return $unit->refresh();
    }

    public function deleteUnit(Unit $unit): void
    {
        $unit->delete();
    }

    public function restoreUnit(Unit $unit): Unit
    {
        $unit->restore();

        return $unit->refresh();
    }
}
