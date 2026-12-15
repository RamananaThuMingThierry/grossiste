<?php

namespace App\Interfaces;

use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UnitManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateUnits(array $filters, int $perPage): LengthAwarePaginator;

    public function unitById(int $id, bool $withTrashed = false): ?Unit;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createUnit(array $attributes): Unit;

    /** @param array<string, mixed> $attributes */
    public function updateUnit(Unit $unit, array $attributes): Unit;

    public function deleteUnit(Unit $unit): void;

    public function restoreUnit(Unit $unit): Unit;
}
