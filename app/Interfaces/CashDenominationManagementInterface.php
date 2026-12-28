<?php

namespace App\Interfaces;

use App\Models\CashDenomination;
use Illuminate\Support\Collection;

interface CashDenominationManagementInterface
{
    /** @return Collection<int, CashDenomination> */
    public function all(): Collection;

    public function find(int $id): ?CashDenomination;

    public function combinationExists(string $currency, string $value, string $type, ?int $ignoreId = null): bool;

    public function hasCountItems(CashDenomination $cashDenomination): bool;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): CashDenomination;

    /** @param array<string, mixed> $attributes */
    public function update(CashDenomination $cashDenomination, array $attributes): CashDenomination;

    public function delete(CashDenomination $cashDenomination): void;
}
