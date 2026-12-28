<?php

namespace App\Repositories;

use App\Enums\CashSessionStatus;
use App\Interfaces\CashSessionCountManagementInterface;
use App\Models\CashDenomination;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use Illuminate\Support\Collection;

class CashSessionCountManagementRepository implements CashSessionCountManagementInterface
{
    public function forActor(int $actorId, bool $canVerify): Collection
    {
        return CashSessionCount::query()
            ->with(['cashSession.cashRegister:id,code,name', 'cashSession.user:id,name', 'counter:id,name', 'verifier:id,name', 'items'])
            ->whereHas('cashSession', fn ($query) => $query->when(! $canVerify, fn ($sessionQuery) => $sessionQuery->where('user_id', $actorId)))
            ->latest('created_at')
            ->get();
    }

    public function denominations(?string $currency = null): Collection
    {
        return CashDenomination::query()->when($currency !== null, fn ($query) => $query->where('currency', $currency))->where('is_active', true)->orderBy('currency')->orderBy('sort_order')->orderBy('value')->get();
    }

    public function openSessions(int $actorId, bool $canVerify): Collection
    {
        return CashSession::query()->with('cashRegister:id,name')->whereIn('status', [CashSessionStatus::OPEN->value, CashSessionStatus::COUNTING->value])->when(! $canVerify, fn ($query) => $query->where('user_id', $actorId))->orderByDesc('opened_at')->get();
    }

    public function lockSession(int $id): ?CashSession
    {
        return CashSession::query()->with('cashRegister')->lockForUpdate()->find($id);
    }

    public function lockCount(int $id): ?CashSessionCount
    {
        return CashSessionCount::query()->with('cashSession.cashRegister', 'items')->lockForUpdate()->find($id);
    }

    public function create(array $attributes): CashSessionCount
    {
        return CashSessionCount::query()->create($attributes)->load(['cashSession.cashRegister:id,code,name', 'counter:id,name', 'items']);
    }

    public function save(CashSessionCount $count): CashSessionCount
    {
        $count->save();

        return $count->refresh()->load(['cashSession.cashRegister:id,code,name', 'counter:id,name', 'verifier:id,name', 'items']);
    }
}
