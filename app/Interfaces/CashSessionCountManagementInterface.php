<?php

namespace App\Interfaces;

use App\Models\CashDenomination;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use Illuminate\Support\Collection;

interface CashSessionCountManagementInterface
{
    /** @return Collection<int, CashSessionCount> */
    public function forActor(int $actorId, bool $canVerify): Collection;

    /** @return Collection<int, CashDenomination> */
    public function denominations(?string $currency = null): Collection;

    /** @return Collection<int, CashSession> */
    public function openSessions(int $actorId, bool $canVerify): Collection;

    public function lockSession(int $id): ?CashSession;

    public function lockCount(int $id): ?CashSessionCount;

    public function create(array $attributes): CashSessionCount;

    public function save(CashSessionCount $count): CashSessionCount;
}
