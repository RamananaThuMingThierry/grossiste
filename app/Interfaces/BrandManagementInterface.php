<?php

namespace App\Interfaces;

use App\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BrandManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateBrands(array $filters, int $perPage): LengthAwarePaginator;

    public function brandById(int $id, bool $withTrashed = false): ?Brand;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createBrand(array $attributes): Brand;

    /** @param array<string, mixed> $attributes */
    public function updateBrand(Brand $brand, array $attributes): Brand;

    public function deleteBrand(Brand $brand): void;

    public function restoreBrand(Brand $brand): Brand;
}
