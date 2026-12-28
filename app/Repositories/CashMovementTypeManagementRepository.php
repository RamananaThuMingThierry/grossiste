<?php

namespace App\Repositories;

use App\Interfaces\CashMovementTypeManagementInterface;
use App\Models\CashMovementType;
use Illuminate\Support\Collection;

class CashMovementTypeManagementRepository implements CashMovementTypeManagementInterface
{
    public function all(): Collection
    {
        return CashMovementType::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    public function find(int $id): ?CashMovementType
    {
        return CashMovementType::query()->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return CashMovementType::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function create(array $attributes): CashMovementType
    {
        return CashMovementType::query()->create($attributes);
    }

    public function update(CashMovementType $cashMovementType, array $attributes): CashMovementType
    {
        $cashMovementType->fill($attributes)->save();

        return $cashMovementType->refresh();
    }

    public function delete(CashMovementType $cashMovementType): void
    {
        $cashMovementType->delete();
    }
}
