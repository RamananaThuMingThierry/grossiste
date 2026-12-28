<?php

namespace App\Interfaces;

use App\Models\CashRegister;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CashRegisterManagementInterface
{
    public function paginate(string $search, ?bool $isActive, bool $trashed, int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Warehouse> */
    public function warehouses(): Collection;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes, User $actor): CashRegister;

    /** @param array<string, mixed> $attributes */
    public function update(CashRegister $cashRegister, array $attributes): CashRegister;

    public function findByEncryptedId(string $encryptedId, bool $withTrashed = false): ?CashRegister;

    public function delete(CashRegister $cashRegister): void;

    public function restore(CashRegister $cashRegister): CashRegister;

    /** @return Collection<int, User> */
    public function activeUsers(): Collection;

    /** @return Collection<int, int> */
    public function activeUserIds(array $userIds): Collection;

    public function syncUsers(CashRegister $cashRegister, array $userIds, int $assignedBy): void;
}
