<?php

namespace App\Interfaces;

use App\Models\CashMovement;
use App\Models\CashMovementType;
use App\Models\CashSession;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CashMovementManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator;

    /** @return Collection<int, CashSession> */
    public function openSessions(User $user, bool $canManageAll): Collection;

    /** @return Collection<int, CashMovementType> */
    public function activeMovementTypes(): Collection;

    /** @return Collection<int, PaymentMethod> */
    public function activePaymentMethods(): Collection;

    public function lockOpenSession(int $sessionId): ?CashSession;

    public function activeMovementType(int $movementTypeId): ?CashMovementType;

    public function activePaymentMethod(int $paymentMethodId): ?PaymentMethod;

    public function lockMovement(int $movementId): ?CashMovement;

    public function movementHasReversal(int $movementId): bool;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): CashMovement;

    public function movementById(int $movementId): ?CashMovement;
}
