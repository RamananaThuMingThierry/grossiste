<?php

namespace App\Repositories;

use App\Interfaces\CashDenominationManagementInterface;
use App\Models\CashDenomination;
use Illuminate\Support\Collection;

class CashDenominationManagementRepository implements CashDenominationManagementInterface
{
    public function all(): Collection
    {
        return CashDenomination::query()->orderBy('currency')->orderBy('sort_order')->orderByDesc('value')->get();
    }

    public function find(int $id): ?CashDenomination
    {
        return CashDenomination::query()->find($id);
    }

    public function combinationExists(string $currency, string $value, string $type, ?int $ignoreId = null): bool
    {
        return CashDenomination::query()->where('currency', $currency)->where('value', $value)->where('type', $type)->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))->exists();
    }

    public function hasCountItems(CashDenomination $cashDenomination): bool
    {
        return $cashDenomination->countItems()->exists();
    }

    public function create(array $attributes): CashDenomination
    {
        return CashDenomination::query()->create($attributes);
    }

    public function update(CashDenomination $cashDenomination, array $attributes): CashDenomination
    {
        $cashDenomination->fill($attributes)->save();

        return $cashDenomination->refresh();
    }

    public function delete(CashDenomination $cashDenomination): void
    {
        $cashDenomination->delete();
    }
}
