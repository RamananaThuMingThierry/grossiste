<?php

namespace App\Repositories;

use App\Enums\CashCountStatus;
use App\Enums\CashCountType;
use App\Enums\CashSessionStatus;
use App\Enums\RoleEnum;
use App\Interfaces\CashSessionManagementInterface;
use App\Models\CashDenomination;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CashSessionManagementRepository implements CashSessionManagementInterface
{
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator
    {
        return CashSession::query()
            ->with(['cashRegister:id,code,name,warehouse_id', 'cashRegister.warehouse:id,name', 'user:id,name,matricule'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['register_id'] ?? null, fn (Builder $query, int $registerId): Builder => $query->where('cash_register_id', $registerId))
            ->when($userId !== null, fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('opened_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('opened_at', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(fn (Builder $session): Builder => $session->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('cashRegister', fn (Builder $register): Builder => $register->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn (Builder $user): Builder => $user->where('name', 'like', "%{$search}%")->orWhere('matricule', 'like', "%{$search}%")));
            })
            ->orderByDesc('opened_at')->orderByDesc('id')->paginate($perPage);
    }

    public function assignedActiveRegisters(User $user): Collection
    {
        return $user->cashRegisters()
            ->where('cash_registers.is_active', true)
            ->wherePivot('is_active', true)
            ->whereNull('cash_registers.deleted_at')
            ->when($user->hasRole(RoleEnum::CASHIER->value), fn ($query) => $query->whereHas('warehouse.users', fn (Builder $warehouseUsers) => $warehouseUsers->where('users.id', $user->id)->where('warehouse_users.is_active', true)))
            ->with('warehouse:id,name')
            ->orderBy('cash_registers.name')
            ->get(['cash_registers.id', 'cash_registers.code', 'cash_registers.name', 'cash_registers.currency', 'cash_registers.requires_closing_validation', 'cash_registers.blind_count_enabled']);
    }

    public function activeDenominations(string $currency): Collection
    {
        return CashDenomination::query()->where('currency', $currency)->where('is_active', true)->orderByDesc('value')->get();
    }

    public function activeDenomination(int $id, string $currency): ?CashDenomination
    {
        return CashDenomination::query()->where('currency', $currency)->where('is_active', true)->find($id);
    }

    public function activeSessionForUser(User $user): ?CashSession
    {
        return CashSession::query()->with('cashRegister:id,name')->where('user_id', $user->id)
            ->whereIn('status', [CashSessionStatus::OPEN->value, CashSessionStatus::COUNTING->value, CashSessionStatus::PENDING_VALIDATION->value])
            ->latest('opened_at')->first();
    }

    public function hasUnfinishedSessionForUser(User $user): bool
    {
        return CashSession::query()->where('user_id', $user->id)
            ->whereIn('status', [CashSessionStatus::OPEN->value, CashSessionStatus::COUNTING->value, CashSessionStatus::PENDING_VALIDATION->value])
            ->exists();
    }

    public function lockActiveRegister(int $registerId): ?CashRegister
    {
        return CashRegister::query()->where('is_active', true)->lockForUpdate()->find($registerId);
    }

    public function userIsAssignedToRegister(User $user, CashRegister $cashRegister): bool
    {
        return $user->cashRegisters()
            ->whereKey($cashRegister->id)
            ->wherePivot('is_active', true)
            ->when($user->hasRole(RoleEnum::CASHIER->value), fn ($query) => $query->whereHas('warehouse.users', fn (Builder $warehouseUsers) => $warehouseUsers->where('users.id', $user->id)->where('warehouse_users.is_active', true)))
            ->exists();
    }

    public function hasUnfinishedSession(CashRegister $cashRegister): bool
    {
        return $cashRegister->sessions()
            ->whereIn('status', [CashSessionStatus::OPEN->value, CashSessionStatus::COUNTING->value, CashSessionStatus::PENDING_VALIDATION->value])
            ->exists();
    }

    public function create(array $attributes): CashSession
    {
        return CashSession::query()->create($attributes)->load(['cashRegister:id,code,name,warehouse_id', 'cashRegister.warehouse:id,name', 'user:id,name,matricule']);
    }

    public function createOpeningCount(CashSession $cashSession, User $actor, array $items, string $amount): CashSessionCount
    {
        $count = $cashSession->counts()->create([
            'reference' => 'CC-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'type' => CashCountType::OPENING,
            'status' => CashCountStatus::VERIFIED,
            'currency' => $cashSession->currency,
            'expected_amount' => $amount,
            'counted_amount' => $amount,
            'difference_amount' => '0.00',
            'is_blind_count' => false,
            'counted_by' => $actor->id,
            'counted_at' => now(),
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);
        $count->items()->createMany($items);

        return $count->load('items');
    }

    public function lockSession(int $sessionId): ?CashSession
    {
        return CashSession::query()->lockForUpdate()->find($sessionId);
    }

    public function save(CashSession $cashSession): CashSession
    {
        $cashSession->save();

        return $cashSession->refresh()->load(['cashRegister:id,code,name,warehouse_id', 'cashRegister.warehouse:id,name', 'user:id,name,matricule']);
    }

    public function movementTotal(int $sessionId, string $direction): float
    {
        return (float) CashMovement::query()->where('cash_session_id', $sessionId)->where('direction', $direction)->sum('amount');
    }

    public function hasMovements(int $sessionId): bool
    {
        return CashMovement::query()->where('cash_session_id', $sessionId)->exists();
    }
}
