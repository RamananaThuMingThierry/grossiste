<?php

namespace App\Interfaces;

use App\Models\Packaging;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginatePackagings(array $filters, int $perPage): LengthAwarePaginator;

    public function packagingById(int $id, bool $withTrashed = false): ?Packaging;

    public function packagingTypeById(int $id): ?int;

    public function packagingTypeOptions(): Collection;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createPackaging(array $attributes): Packaging;

    /** @param array<string, mixed> $attributes */
    public function updatePackaging(Packaging $packaging, array $attributes): Packaging;

    public function deletePackaging(Packaging $packaging): void;

    public function restorePackaging(Packaging $packaging): Packaging;
}
