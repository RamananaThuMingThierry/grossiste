<?php

namespace App\Services;

use App\Enums\CashCountStatus;
use App\Enums\CashCountType;
use App\Enums\CashMovementDirection;
use App\Enums\CashSessionStatus;
use App\Enums\RoleEnum;
use App\Interfaces\CashSessionManagementInterface;
use App\Models\CashDenomination;
use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\CashSessionCount;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashSessionManagementService
{
    public function __construct(private CashSessionManagementInterface $cashSessionRepository) {}

    /** @param array<string, mixed> $filters */
    public function sessions(array $filters, int $perPage, User $actor): LengthAwarePaginator
    {
        if (isset($filters['register_encrypted_id'])) {
            $filters['register_id'] = $this->decryptId($filters['register_encrypted_id'], 'register_encrypted_id');
        }

        return $this->cashSessionRepository->paginate($filters, $perPage, $actor->can('cash_sessions.validate') ? null : $actor->id);
    }

    /** @return Collection<int, CashRegister> */
    public function openOptions(User $actor): Collection
    {
        return $this->cashSessionRepository->assignedActiveRegisters($actor);
    }

    /** @return Collection<int, CashDenomination> */
    public function activeDenominations(string $currency): Collection
    {
        return $this->cashSessionRepository->activeDenominations($currency);
    }

    public function activeSession(User $actor): ?CashSession
    {
        return $this->cashSessionRepository->activeSessionForUser($actor);
    }

    /** @param array<string, mixed> $data */
    public function open(array $data, User $actor): CashSession
    {
        $registerId = $this->decryptId($data['register_encrypted_id'], 'register_encrypted_id');

        return DB::transaction(function () use ($data, $actor, $registerId): CashSession {
            if ($actor->hasRole(RoleEnum::CASHIER->value) && $this->cashSessionRepository->hasUnfinishedSessionForUser($actor)) {
                throw ValidationException::withMessages(['register_encrypted_id' => 'Vous avez déjà une session de caisse en cours. Reprenez-la avant d’en ouvrir une autre.']);
            }
            $cashRegister = $this->cashSessionRepository->lockActiveRegister($registerId);
            if ($cashRegister === null || ! $this->cashSessionRepository->userIsAssignedToRegister($actor, $cashRegister)) {
                throw ValidationException::withMessages(['register_encrypted_id' => 'La caisse est inactive ou ne vous est pas affectée.']);
            }

            if ($this->cashSessionRepository->hasUnfinishedSession($cashRegister)) {
                throw ValidationException::withMessages(['register_encrypted_id' => 'Une session non terminée existe déjà pour cette caisse.']);
            }

            $openingItems = [];
            $openingAmountCents = isset($data['opening_items']) ? 0 : $this->amountInCents((float) $data['opening_amount']);
            foreach ($data['opening_items'] ?? [] as $openingItem) {
                $denominationId = $this->decryptId($openingItem['denomination_encrypted_id'], 'opening_items');
                $denomination = $this->cashSessionRepository->activeDenomination($denominationId, $cashRegister->currency);
                if ($denomination === null) {
                    throw ValidationException::withMessages(['opening_items' => 'Une dénomination sélectionnée est inactive ou ne correspond pas à la devise de la caisse.']);
                }
                $quantity = (int) $openingItem['quantity'];
                $itemAmountCents = $this->amountInCents((float) $denomination->value) * $quantity;
                $openingAmountCents += $itemAmountCents;
                $openingItems[] = [
                    'cash_denomination_id' => $denomination->id,
                    'denomination_name' => $denomination->name,
                    'denomination_value' => $denomination->value,
                    'quantity' => $quantity,
                    'total_amount' => number_format($itemAmountCents / 100, 2, '.', ''),
                ];
            }

            $openedAt = now();
            $cashSession = $this->cashSessionRepository->create([
                'reference' => 'CS-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'cash_register_id' => $cashRegister->id,
                'user_id' => $actor->id,
                'currency' => $cashRegister->currency,
                'status' => CashSessionStatus::OPEN,
                'opening_amount' => number_format($openingAmountCents / 100, 2, '.', ''),
                'opened_at' => $openedAt,
                'opened_by' => $actor->id,
                'opening_notes' => $data['opening_notes'] ?? null,
            ]);

            if ($openingItems !== []) {
                $this->cashSessionRepository->createOpeningCount($cashSession, $actor, $openingItems, number_format($openingAmountCents / 100, 2, '.', ''));
            }

            return $cashSession;
        });
    }

    /** @param array{encrypted_id: string, cash_session_count_encrypted_id: string, closing_notes?: ?string} $data */
    public function close(array $data, User $actor): CashSession
    {
        $sessionId = $this->decryptId($data['encrypted_id']);

        return DB::transaction(function () use ($data, $actor, $sessionId): CashSession {
            $cashSession = $this->cashSessionRepository->lockSession($sessionId);
            if ($cashSession === null || ! in_array($cashSession->status, [CashSessionStatus::OPEN, CashSessionStatus::COUNTING], true)) {
                throw ValidationException::withMessages(['encrypted_id' => 'Seule une session ouverte peut être clôturée.']);
            }
            if ((int) $cashSession->user_id !== (int) $actor->id && ! $actor->can('cash_sessions.validate')) {
                throw ValidationException::withMessages(['encrypted_id' => 'Vous ne pouvez clôturer que votre propre session.']);
            }
            $countId = $this->decryptId($data['cash_session_count_encrypted_id'], 'cash_session_count_encrypted_id');
            $count = CashSessionCount::query()->whereKey($countId)->where('cash_session_id', $sessionId)->where('type', CashCountType::CLOSING->value)->whereIn('status', [CashCountStatus::SUBMITTED->value, CashCountStatus::VERIFIED->value])->first();
            if ($count === null || ! in_array($count->status, [CashCountStatus::SUBMITTED, CashCountStatus::VERIFIED], true)) {
                throw ValidationException::withMessages(['cash_session_count_encrypted_id' => 'La clôture exige un comptage de clôture soumis ou vérifié.']);
            }

            $totalCashIn = $this->cashSessionRepository->movementTotal($sessionId, CashMovementDirection::IN->value);
            $totalCashOut = $this->cashSessionRepository->movementTotal($sessionId, CashMovementDirection::OUT->value);
            $expectedAmount = $this->amountInCents((float) $cashSession->opening_amount)
                + $this->amountInCents($totalCashIn)
                - $this->amountInCents($totalCashOut);
            $countedAmount = $this->amountInCents((float) $count->counted_amount);
            $now = now();

            $cashSession->fill([
                'total_cash_in' => number_format($totalCashIn, 2, '.', ''),
                'total_cash_out' => number_format($totalCashOut, 2, '.', ''),
                'expected_amount' => number_format($expectedAmount / 100, 2, '.', ''),
                'counted_amount' => number_format($countedAmount / 100, 2, '.', ''),
                'difference_amount' => number_format(($countedAmount - $expectedAmount) / 100, 2, '.', ''),
                'closing_notes' => $data['closing_notes'] ?? null,
            ]);

            if ($cashSession->cashRegister->requires_closing_validation) {
                $cashSession->fill([
                    'status' => CashSessionStatus::PENDING_VALIDATION,
                    'closing_requested_at' => $now,
                    'closing_requested_by' => $actor->id,
                ]);
            } else {
                if ($count->status === CashCountStatus::SUBMITTED) {
                    $count->fill(['status' => CashCountStatus::VERIFIED, 'verified_by' => $actor->id, 'verified_at' => $now])->save();
                }
                $cashSession->fill([
                    'status' => CashSessionStatus::CLOSED,
                    'closed_at' => $now,
                    'closed_by' => $actor->id,
                ]);
            }

            return $this->cashSessionRepository->save($cashSession);
        });
    }

    public function validateSession(string $encryptedId, User $actor): CashSession
    {
        $sessionId = $this->decryptId($encryptedId);

        return DB::transaction(function () use ($actor, $sessionId): CashSession {
            $cashSession = $this->cashSessionRepository->lockSession($sessionId);
            if ($cashSession === null || $cashSession->status !== CashSessionStatus::PENDING_VALIDATION) {
                throw ValidationException::withMessages(['encrypted_id' => 'Seule une clôture en attente peut être validée.']);
            }

            $cashSession->fill([
                'status' => CashSessionStatus::CLOSED,
                'closed_at' => now(),
                'closed_by' => $actor->id,
                'validated_at' => now(),
                'validated_by' => $actor->id,
            ]);
            CashSessionCount::query()->where('cash_session_id', $cashSession->id)->where('type', CashCountType::CLOSING->value)->where('status', CashCountStatus::SUBMITTED->value)->latest('counted_at')->first()?->fill(['status' => CashCountStatus::VERIFIED, 'verified_by' => $actor->id, 'verified_at' => now()])->save();

            return $this->cashSessionRepository->save($cashSession);
        });
    }

    /** @param array{encrypted_id: string, cancellation_reason: string} $data */
    public function cancel(array $data, User $actor): CashSession
    {
        $sessionId = $this->decryptId($data['encrypted_id']);

        return DB::transaction(function () use ($actor, $data, $sessionId): CashSession {
            $cashSession = $this->cashSessionRepository->lockSession($sessionId);
            if ($cashSession === null || $cashSession->status !== CashSessionStatus::OPEN) {
                throw ValidationException::withMessages(['encrypted_id' => 'Seule une session ouverte peut être annulée.']);
            }
            if ($this->cashSessionRepository->hasMovements($sessionId)) {
                throw ValidationException::withMessages(['encrypted_id' => 'Une session avec des mouvements ne peut pas être annulée.']);
            }

            $cashSession->fill([
                'status' => CashSessionStatus::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => $data['cancellation_reason'],
            ]);

            return $this->cashSessionRepository->save($cashSession);
        });
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'La session ou la caisse sélectionnée est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'La session ou la caisse sélectionnée est invalide.']);
        }

        return (int) $id;
    }

    private function amountInCents(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
