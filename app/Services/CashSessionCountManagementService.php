<?php

namespace App\Services;

use App\Enums\CashCountStatus;
use App\Enums\CashCountType;
use App\Enums\CashMovementDirection;
use App\Enums\CashSessionStatus;
use App\Interfaces\CashSessionCountManagementInterface;
use App\Models\CashDenomination;
use App\Models\CashSessionCount;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashSessionCountManagementService
{
    public function __construct(private CashSessionCountManagementInterface $repository) {}

    /** @return array{counts: Collection, denominations: Collection, sessions: Collection} */
    public function index(User $actor): array
    {
        $canVerify = $actor->can('cash_session_counts.verify');

        return ['counts' => $this->repository->forActor($actor->id, $canVerify), 'denominations' => $this->repository->denominations(), 'sessions' => $this->repository->openSessions($actor->id, $canVerify)];
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): CashSessionCount
    {
        $sessionId = $this->decryptId($data['cash_session_encrypted_id'], 'cash_session_encrypted_id');

        return DB::transaction(function () use ($actor, $data, $sessionId): CashSessionCount {
            $session = $this->repository->lockSession($sessionId);
            if ($session === null || ! in_array($session->status, [CashSessionStatus::OPEN, CashSessionStatus::COUNTING], true)) {
                throw ValidationException::withMessages(['cash_session_encrypted_id' => 'Le comptage exige une session ouverte.']);
            }
            if ((int) $session->user_id !== (int) $actor->id && ! $actor->can('cash_session_counts.verify')) {
                throw ValidationException::withMessages(['cash_session_encrypted_id' => 'Vous ne pouvez pas compter cette session.']);
            }
            if ($this->repository->denominations($session->currency)->isEmpty()) {
                throw ValidationException::withMessages(['cash_session_encrypted_id' => 'Aucune dénomination active n’est configurée pour '.$session->currency.'.']);
            }

            $isBlind = (bool) $session->cashRegister->blind_count_enabled;

            return $this->repository->create([
                'reference' => 'CC-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'cash_session_id' => $session->id,
                'type' => CashCountType::from($data['type']),
                'status' => CashCountStatus::DRAFT,
                'currency' => $session->currency,
                'is_blind_count' => $isBlind,
                'notes' => $data['notes'] ?? null,
                'counted_by' => $actor->id,
            ]);
        });
    }

    /** @param array{items: list<array{denomination_encrypted_id: string, quantity: int}>, notes?: ?string} $data */
    public function update(string $encryptedId, array $data, User $actor): CashSessionCount
    {
        $id = $this->decryptId($encryptedId);

        return DB::transaction(function () use ($actor, $data, $id): CashSessionCount {
            $count = $this->repository->lockCount($id);
            if ($count === null || $count->status !== CashCountStatus::DRAFT) {
                throw ValidationException::withMessages(['encrypted_id' => 'Seul un brouillon peut être modifié.']);
            }
            $this->authorizeSession($count, $actor);
            foreach ($count->items as $existingItem) {
                $existingItem->delete();
            }

            foreach ($data['items'] as $item) {
                $denomination = CashDenomination::query()->where('currency', $count->currency)->where('is_active', true)->find($this->decryptId($item['denomination_encrypted_id'], 'items'));
                if ($denomination === null) {
                    throw ValidationException::withMessages(['items' => 'Une dénomination sélectionnée n’est plus active.']);
                }
                $quantity = (int) $item['quantity'];
                $amount = (int) round((float) $denomination->value * 100) * $quantity;
                $count->items()->create(['cash_denomination_id' => $denomination->id, 'denomination_name' => $denomination->name, 'denomination_value' => $denomination->value, 'quantity' => $quantity, 'total_amount' => number_format($amount / 100, 2, '.', '')]);
            }
            $count->notes = $data['notes'] ?? $count->notes;

            return $this->repository->save($count);
        });
    }

    public function submit(string $encryptedId, User $actor): CashSessionCount
    {
        $id = $this->decryptId($encryptedId);

        return DB::transaction(function () use ($actor, $id): CashSessionCount {
            $count = $this->repository->lockCount($id);
            if ($count === null || $count->status !== CashCountStatus::DRAFT || $count->items->isEmpty()) {
                throw ValidationException::withMessages(['encrypted_id' => 'Enregistrez les lignes du comptage avant de le soumettre.']);
            }
            $this->authorizeSession($count, $actor);
            $session = $this->repository->lockSession($count->cash_session_id);
            $expected = (int) round((float) $session->opening_amount * 100)
                + (int) round((float) $session->movements()->where('direction', CashMovementDirection::IN->value)->sum('amount') * 100)
                - (int) round((float) $session->movements()->where('direction', CashMovementDirection::OUT->value)->sum('amount') * 100);
            $counted = (int) round($count->items->sum(fn ($item): float => (float) $item->total_amount) * 100);
            $count->fill(['status' => CashCountStatus::SUBMITTED, 'counted_amount' => number_format($counted / 100, 2, '.', ''), 'expected_amount' => number_format($expected / 100, 2, '.', ''), 'difference_amount' => number_format(($counted - $expected) / 100, 2, '.', ''), 'counted_at' => now()]);
            if ($count->type === CashCountType::CLOSING) {
                $session->status = CashSessionStatus::COUNTING;
                $session->save();
            }

            return $this->repository->save($count);
        });
    }

    public function review(string $encryptedId, bool $approve, User $actor, ?string $notes = null): CashSessionCount
    {
        $id = $this->decryptId($encryptedId);

        return DB::transaction(function () use ($actor, $approve, $id, $notes): CashSessionCount {
            $count = $this->repository->lockCount($id);
            if ($count === null || $count->status !== CashCountStatus::SUBMITTED) {
                throw ValidationException::withMessages(['encrypted_id' => 'Seul un comptage soumis peut être vérifié.']);
            }
            $count->fill(['status' => $approve ? CashCountStatus::VERIFIED : CashCountStatus::REJECTED, 'verified_by' => $actor->id, 'verified_at' => now(), 'notes' => $notes ?: $count->notes]);
            if (! $approve && $count->type === CashCountType::CLOSING && $count->cashSession->status === CashSessionStatus::COUNTING) {
                $count->cashSession->status = CashSessionStatus::OPEN;
                $count->cashSession->save();
            }

            return $this->repository->save($count);
        });
    }

    private function authorizeSession(CashSessionCount $count, User $actor): void
    {
        if ((int) $count->cashSession->user_id !== (int) $actor->id && ! $actor->can('cash_session_counts.verify')) {
            throw ValidationException::withMessages(['encrypted_id' => 'Vous ne pouvez pas gérer ce comptage.']);
        }
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }
        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
