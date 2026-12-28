<?php

namespace App\Services;

use App\Interfaces\CashMovementManagementInterface;
use App\Models\CashMovement;
use App\Models\CashMovementType;
use App\Models\CashSession;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CashMovementManagementService
{
    public function __construct(private CashMovementManagementInterface $repository) {}

    /** @param array<string, mixed> $filters */
    public function movements(array $filters, int $perPage, User $actor): LengthAwarePaginator
    {
        if (isset($filters['session_encrypted_id'])) {
            $filters['session_id'] = $this->decryptId($filters['session_encrypted_id'], 'session_encrypted_id');
        }

        return $this->repository->paginate($filters, $perPage, $actor->can('cash_movements.reverse') ? null : $actor->id);
    }

    /** @return array{sessions: Collection<int, CashSession>, movement_types: Collection<int, CashMovementType>, payment_methods: Collection<int, PaymentMethod>} */
    public function options(User $actor): array
    {
        return [
            'sessions' => $this->repository->openSessions($actor, $actor->can('cash_movements.reverse')),
            'movement_types' => $this->repository->activeMovementTypes(),
            'payment_methods' => $this->repository->activePaymentMethods(),
        ];
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): CashMovement
    {
        $sessionId = $this->decryptId($data['cash_session_encrypted_id'], 'cash_session_encrypted_id');
        $movementTypeId = $this->decryptId($data['cash_movement_type_encrypted_id'], 'cash_movement_type_encrypted_id');
        $paymentMethodId = $this->decryptId($data['payment_method_encrypted_id'], 'payment_method_encrypted_id');
        $attachmentPath = null;

        try {
            return DB::transaction(function () use ($actor, &$attachmentPath, $data, $movementTypeId, $paymentMethodId, $sessionId): CashMovement {
                $cashSession = $this->repository->lockOpenSession($sessionId);
                if ($cashSession === null) {
                    throw ValidationException::withMessages(['cash_session_encrypted_id' => 'Le mouvement doit être enregistré dans une session ouverte.']);
                }
                $this->ensureSessionAccess($cashSession, $actor);

                $movementType = $this->repository->activeMovementType($movementTypeId);
                $paymentMethod = $this->repository->activePaymentMethod($paymentMethodId);
                if ($movementType === null) {
                    throw ValidationException::withMessages(['cash_movement_type_encrypted_id' => 'Le type de mouvement sélectionné est inactif ou introuvable.']);
                }
                if ($paymentMethod === null) {
                    throw ValidationException::withMessages(['payment_method_encrypted_id' => 'Le mode de paiement sélectionné est inactif ou introuvable.']);
                }

                $this->validateRequirements($data, $movementType, $paymentMethod);
                $attachmentPath = $this->storeAttachment($data['attachment'] ?? null, (int) $cashSession->id);

                return $this->repository->create([
                    'reference' => 'CM-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                    'cash_session_id' => $cashSession->id,
                    'cash_movement_type_id' => $movementType->id,
                    'payment_method_id' => $paymentMethod->id,
                    'direction' => $movementType->direction,
                    'amount' => number_format((float) $data['amount'], 2, '.', ''),
                    'currency' => $cashSession->currency,
                    'document_reference' => isset($data['document_reference']) ? trim($data['document_reference']) : null,
                    'external_reference' => isset($data['external_reference']) ? trim($data['external_reference']) : null,
                    'description' => $data['description'] ?? null,
                    'reason' => $data['reason'] ?? null,
                    'attachment' => $attachmentPath,
                    'occurred_at' => now(),
                    'created_by' => $actor->id,
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function reverse(array $data, User $actor): CashMovement
    {
        $movementId = $this->decryptId($data['encrypted_id']);
        $reversalTypeId = $this->decryptId($data['reversal_type_encrypted_id'], 'reversal_type_encrypted_id');
        $candidate = $this->repository->movementById($movementId);
        if ($candidate === null) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le mouvement sélectionné est introuvable.']);
        }
        $attachmentPath = null;

        try {
            return DB::transaction(function () use ($actor, &$attachmentPath, $candidate, $data, $movementId, $reversalTypeId): CashMovement {
                $cashSession = $this->repository->lockOpenSession((int) $candidate->cash_session_id);
                if ($cashSession === null) {
                    throw ValidationException::withMessages(['encrypted_id' => 'Seul un mouvement d’une session ouverte peut être contre-passé.']);
                }
                $this->ensureSessionAccess($cashSession, $actor);

                $movement = $this->repository->lockMovement($movementId);
                if ($movement === null || (int) $movement->cash_session_id !== (int) $cashSession->id) {
                    throw ValidationException::withMessages(['encrypted_id' => 'Le mouvement sélectionné est introuvable.']);
                }
                if ($movement->reversal_of_id !== null || $this->repository->movementHasReversal($movementId)) {
                    throw ValidationException::withMessages(['encrypted_id' => 'Ce mouvement a déjà été contre-passé ou constitue une contre-passation.']);
                }

                $movementType = $this->repository->activeMovementType($reversalTypeId);
                if ($movementType === null || $movementType->direction->value === $movement->direction->value) {
                    throw ValidationException::withMessages(['reversal_type_encrypted_id' => 'Choisissez un type actif de sens opposé au mouvement initial.']);
                }
                $paymentMethod = $movement->paymentMethod;
                if ($paymentMethod === null) {
                    throw ValidationException::withMessages(['encrypted_id' => 'Le mode de paiement initial est introuvable.']);
                }

                $this->validateRequirements($data, $movementType, $paymentMethod, true);
                $attachmentPath = $this->storeAttachment($data['attachment'] ?? null, (int) $cashSession->id);

                return $this->repository->create([
                    'reference' => 'CM-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                    'cash_session_id' => $cashSession->id,
                    'cash_movement_type_id' => $movementType->id,
                    'payment_method_id' => $movement->payment_method_id,
                    'direction' => $movementType->direction,
                    'amount' => $movement->amount,
                    'currency' => $movement->currency,
                    'document_reference' => $data['document_reference'] ?? $movement->document_reference,
                    'external_reference' => $data['external_reference'] ?? null,
                    'description' => $data['description'] ?? 'Contre-passation du mouvement '.$movement->reference,
                    'reason' => trim($data['reason']),
                    'attachment' => $attachmentPath,
                    'reversal_of_id' => $movement->id,
                    'occurred_at' => now(),
                    'created_by' => $actor->id,
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }
    }

    public function attachment(string $encryptedId, User $actor): CashMovement
    {
        $movement = $this->repository->movementById($this->decryptId($encryptedId));
        if ($movement === null) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le mouvement sélectionné est introuvable.']);
        }
        $this->ensureSessionAccess($movement->cashSession, $actor);
        if (! is_string($movement->attachment) || ! Storage::disk('local')->exists($movement->attachment)) {
            throw ValidationException::withMessages(['attachment' => 'Le justificatif est introuvable.']);
        }

        return $movement;
    }

    private function ensureSessionAccess(CashSession $cashSession, User $actor): void
    {
        if ((int) $cashSession->user_id !== (int) $actor->id && ! $actor->can('cash_movements.reverse')) {
            throw ValidationException::withMessages(['cash_session_encrypted_id' => 'Vous ne pouvez pas gérer les mouvements de cette session.']);
        }
    }

    /** @param array<string, mixed> $data */
    private function validateRequirements(array $data, CashMovementType $movementType, PaymentMethod $paymentMethod, bool $isReversal = false): void
    {
        if (($movementType->requires_reason || $isReversal) && trim((string) ($data['reason'] ?? '')) === '') {
            throw ValidationException::withMessages(['reason' => 'Un motif est requis pour ce mouvement.']);
        }
        if (($movementType->requires_attachment || $paymentMethod->requires_attachment) && ! (($data['attachment'] ?? null) instanceof UploadedFile)) {
            throw ValidationException::withMessages(['attachment' => 'Une pièce jointe est requise pour ce mouvement.']);
        }
        if ($paymentMethod->requires_reference && trim((string) ($data['external_reference'] ?? '')) === '') {
            throw ValidationException::withMessages(['external_reference' => 'Ce mode de paiement exige une référence externe.']);
        }
    }

    private function storeAttachment(mixed $attachment, int $sessionId): ?string
    {
        if (! $attachment instanceof UploadedFile) {
            return null;
        }

        $path = $attachment->store('cash-movements/'.$sessionId, 'local');
        if (! is_string($path)) {
            throw new RuntimeException('Le justificatif du mouvement de caisse n’a pas pu être stocké.');
        }

        return $path;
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
