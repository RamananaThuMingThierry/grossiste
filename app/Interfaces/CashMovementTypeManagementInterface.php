<?php

namespace App\Interfaces;

use App\Models\CashMovementType;
use Illuminate\Support\Collection;

interface CashMovementTypeManagementInterface
{
    /** @return Collection<int, CashMovementType> */
    public function all(): Collection;

    public function find(int $id): ?CashMovementType;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): CashMovementType;

    /** @param array<string, mixed> $attributes */
    public function update(CashMovementType $cashMovementType, array $attributes): CashMovementType;

    public function delete(CashMovementType $cashMovementType): void;
}
