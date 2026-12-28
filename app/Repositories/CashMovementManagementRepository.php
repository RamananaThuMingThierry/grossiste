<?php

namespace App\Repositories;

use App\Enums\CashSessionStatus;
use App\Interfaces\CashMovementManagementInterface;
use App\Models\CashMovement;
use App\Models\CashMovementType;
use App\Models\CashSession;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CashMovementManagementRepository implements CashMovementManagementInterface
{
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator
    {
        return CashMovement::query()
            ->with([
                'cashSession:id,reference,cash_register_id,user_id,status',
                'cashSession.cashRegister:id,code,name,warehouse_id',
                'cashSession.cashRegister.warehouse:id,name',
                'cashMovementType:id,code,name,direction',
                'paymentMethod:id,code,name,requires_reference,requires_attachment',
                'createdBy:id,name,matricule',
                'reversal:id,reference,reversal_of_id',
                'reversalOf:id,reference',
            ])
            ->when($filters['session_id'] ?? null, fn (Builder $query, int $sessionId): Builder => $query->where('cash_session_id', $sessionId))
            ->when($filters['direction'] ?? null, fn (Builder $query, string $direction): Builder => $query->where('direction', $direction))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '<=', $date))
            ->when($userId !== null, fn (Builder $query): Builder => $query->whereHas('cashSession', fn (Builder $session): Builder => $session->where('user_id', $userId)))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(fn (Builder $movement): Builder => $movement->where('reference', 'like', "%{$search}%")
                    ->orWhere('document_reference', 'like', "%{$search}%")
                    ->orWhere('external_reference', 'like', "%{$search}%")
                    ->orWhereHas('cashSession', fn (Builder $session): Builder => $session->where('reference', 'like', "%{$search}%"))
                    ->orWhereHas('cashMovementType', fn (Builder $type): Builder => $type->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('createdBy', fn (Builder $user): Builder => $user->where('name', 'like', "%{$search}%")));
            })
            ->orderByDesc('occurred_at')->orderByDesc('id')->paginate($perPage);
    }

    public function openSessions(User $user, bool $canManageAll): Collection
    {
        return CashSession::query()
            ->where('status', CashSessionStatus::OPEN->value)
            ->when(! $canManageAll, fn (Builder $query): Builder => $query->where('user_id', $user->id))
            ->with(['cashRegister:id,code,name,warehouse_id', 'cashRegister.warehouse:id,name', 'user:id,name,matricule'])
            ->orderByDesc('opened_at')->get();
    }

    public function activeMovementTypes(): Collection
    {
        return CashMovementType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    public function activePaymentMethods(): Collection
    {
        return PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    public function lockOpenSession(int $sessionId): ?CashSession
    {
        return CashSession::query()->where('status', CashSessionStatus::OPEN->value)->lockForUpdate()->find($sessionId);
    }

    public function activeMovementType(int $movementTypeId): ?CashMovementType
    {
        return CashMovementType::query()->where('is_active', true)->find($movementTypeId);
    }

    public function activePaymentMethod(int $paymentMethodId): ?PaymentMethod
    {
        return PaymentMethod::query()->where('is_active', true)->find($paymentMethodId);
    }

    public function lockMovement(int $movementId): ?CashMovement
    {
        return CashMovement::query()->lockForUpdate()->find($movementId);
    }

    public function movementHasReversal(int $movementId): bool
    {
        return CashMovement::query()->where('reversal_of_id', $movementId)->exists();
    }

    public function create(array $attributes): CashMovement
    {
        return CashMovement::query()->create($attributes)->load([
            'cashSession:id,reference,cash_register_id,user_id,status',
            'cashSession.cashRegister:id,code,name,warehouse_id',
            'cashSession.cashRegister.warehouse:id,name',
            'cashMovementType:id,code,name,direction',
            'paymentMethod:id,code,name,requires_reference,requires_attachment',
            'createdBy:id,name,matricule',
            'reversal:id,reference,reversal_of_id',
            'reversalOf:id,reference',
        ]);
    }

    public function movementById(int $movementId): ?CashMovement
    {
        return CashMovement::query()->with([
            'cashSession:id,reference,cash_register_id,user_id,status',
            'cashSession.cashRegister:id,code,name,warehouse_id',
            'cashSession.cashRegister.warehouse:id,name',
            'cashMovementType:id,code,name,direction',
            'paymentMethod:id,code,name,requires_reference,requires_attachment',
            'createdBy:id,name,matricule',
            'reversal:id,reference,reversal_of_id',
            'reversalOf:id,reference',
        ])->find($movementId);
    }
}
