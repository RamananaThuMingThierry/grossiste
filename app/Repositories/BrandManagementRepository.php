<?php

namespace App\Repositories;

use App\Interfaces\BrandManagementInterface;
use App\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class BrandManagementRepository implements BrandManagementInterface
{
    public function paginateBrands(array $filters, int $perPage): LengthAwarePaginator
    {
        return Brand::query()
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->paginate($perPage);
    }

    public function brandById(int $id, bool $withTrashed = false): ?Brand
    {
        $query = Brand::query();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Brand::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Brand::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createBrand(array $attributes): Brand
    {
        return Brand::query()->create($attributes);
    }

    public function updateBrand(Brand $brand, array $attributes): Brand
    {
        $brand->fill($attributes)->save();

        return $brand->refresh();
    }

    public function deleteBrand(Brand $brand): void
    {
        $brand->delete();
    }

    public function restoreBrand(Brand $brand): Brand
    {
        $brand->restore();

        return $brand->refresh();
    }
}
