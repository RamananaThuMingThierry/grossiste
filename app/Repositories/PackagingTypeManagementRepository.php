<?php

namespace App\Repositories;

use App\Interfaces\PackagingTypeManagementInterface;
use App\Models\PackagingType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PackagingTypeManagementRepository implements PackagingTypeManagementInterface
{
    public function paginatePackagingTypes(array $filters, int $perPage): LengthAwarePaginator
    {
        return PackagingType::query()
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['reusable'] ?? null, fn (Builder $query, string $reusable) => $query->where('is_reusable', $reusable === 'yes'))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function packagingTypeById(int $id, bool $withTrashed = false): ?PackagingType
    {
        $query = PackagingType::query();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return PackagingType::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createPackagingType(array $attributes): PackagingType
    {
        return PackagingType::query()->create($attributes);
    }

    public function updatePackagingType(PackagingType $packagingType, array $attributes): PackagingType
    {
        $packagingType->fill($attributes)->save();

        return $packagingType->refresh();
    }

    public function deletePackagingType(PackagingType $packagingType): void
    {
        $packagingType->delete();
    }

    public function restorePackagingType(PackagingType $packagingType): PackagingType
    {
        $packagingType->restore();

        return $packagingType->refresh();
    }
}
