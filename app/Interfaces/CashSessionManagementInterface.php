<?php

namespace App\Interfaces;

use App\Models\CashDenomination;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CashSessionManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator;

    /** @return Collection<int, CashRegister> */
    public function assignedActiveRegisters(User $user): Collection;

    /** @return Collection<int, CashDenomination> */
    public function activeDenominations(string $currency): Collection;

    public function activeDenomination(int $id, string $currency): ?CashDenomination;

    public function activeSessionForUser(User $user): ?CashSession;

    public function lockActiveRegister(int $registerId): ?CashRegister;

    public function userIsAssignedToRegister(User $user, CashRegister $cashRegister): bool;

    public function hasUnfinishedSession(CashRegister $cashRegister): bool;

    public function hasUnfinishedSessionForUser(User $user): bool;

    public function create(array $attributes): CashSession;

    /** @param list<array{cash_denomination_id: int, denomination_name: string, denomination_value: string, quantity: int, total_amount: string}> $items */
    public function createOpeningCount(CashSession $cashSession, User $actor, array $items, string $amount): CashSessionCount;

    public function lockSession(int $sessionId): ?CashSession;

    public function save(CashSession $cashSession): CashSession;

    public function movementTotal(int $sessionId, string $direction): float;

    public function hasMovements(int $sessionId): bool;
}
