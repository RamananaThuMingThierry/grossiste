<?php

namespace App\Interfaces;

use App\Models\PackagingType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PackagingTypeManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginatePackagingTypes(array $filters, int $perPage): LengthAwarePaginator;

    public function packagingTypeById(int $id, bool $withTrashed = false): ?PackagingType;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createPackagingType(array $attributes): PackagingType;

    /** @param array<string, mixed> $attributes */
    public function updatePackagingType(PackagingType $packagingType, array $attributes): PackagingType;

    public function deletePackagingType(PackagingType $packagingType): void;

    public function restorePackagingType(PackagingType $packagingType): PackagingType;
}
