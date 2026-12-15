<?php

namespace App\Repositories;

use App\Interfaces\PackagingManagementInterface;
use App\Models\Packaging;
use App\Models\PackagingType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PackagingManagementRepository implements PackagingManagementInterface
{
    public function paginatePackagings(array $filters, int $perPage): LengthAwarePaginator
    {
        return Packaging::query()
            ->with('packagingType:id,code,name')
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when(isset($filters['packaging_type_id']), fn (Builder $query) => $query->where('packaging_type_id', $filters['packaging_type_id']))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('size', 'like', "%{$search}%")
                        ->orWhere('material', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function packagingById(int $id, bool $withTrashed = false): ?Packaging
    {
        $query = Packaging::query()->with('packagingType:id,code,name');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function packagingTypeById(int $id): ?int
    {
        return PackagingType::query()
            ->where('is_active', true)
            ->whereKey($id)
            ->value('id');
    }

    public function packagingTypeOptions(): Collection
    {
        return PackagingType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Packaging::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createPackaging(array $attributes): Packaging
    {
        return Packaging::query()->create($attributes)->load('packagingType:id,code,name');
    }

    public function updatePackaging(Packaging $packaging, array $attributes): Packaging
    {
        $packaging->fill($attributes)->save();

        return $packaging->refresh()->load('packagingType:id,code,name');
    }

    public function deletePackaging(Packaging $packaging): void
    {
        $packaging->delete();
    }

    public function restorePackaging(Packaging $packaging): Packaging
    {
        $packaging->restore();

        return $packaging->refresh()->load('packagingType:id,code,name');
    }
}
