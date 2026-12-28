<?php

namespace App\Services;

use App\Interfaces\CashRegisterManagementInterface;
use App\Models\CashRegister;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashRegisterManagementService
{
    public function __construct(private CashRegisterManagementInterface $cashRegisterRepository) {}

    public function registers(string $search, ?bool $isActive, bool $trashed, int $perPage): LengthAwarePaginator
    {
        return $this->cashRegisterRepository->paginate($search, $isActive, $trashed, $perPage);
    }

    /** @return Collection<int, Warehouse> */
    public function warehouses(): Collection
    {
        return $this->cashRegisterRepository->warehouses();
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): CashRegister
    {
        unset($data['encrypted_id']);

        return $this->cashRegisterRepository->create($data, $actor);
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): CashRegister
    {
        $cashRegister = $this->findByEncryptedId($data['encrypted_id']);
        unset($data['encrypted_id']);

        return $this->cashRegisterRepository->update($cashRegister, $data);
    }

    public function delete(string $encryptedId): void
    {
        $this->cashRegisterRepository->delete($this->findByEncryptedId($encryptedId));
    }

    public function restore(string $encryptedId): CashRegister
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'La caisse sélectionnée est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'La caisse sélectionnée est invalide.']);
        }

        $cashRegister = $this->cashRegisterRepository->findByEncryptedId($encryptedId, true);
        if ($cashRegister === null || ! $cashRegister->trashed()) {
            throw ValidationException::withMessages(['encrypted_id' => 'La caisse supprimée est introuvable.']);
        }

        return $this->cashRegisterRepository->restore($cashRegister);
    }

    /** @return array{cash_register: CashRegister, users: Collection<int, User>, assigned_user_ids: Collection<int, int>} */
    public function assignmentOptions(string $encryptedId): array
    {
        $cashRegister = $this->findByEncryptedId($encryptedId);
        $assignedUserIds = $cashRegister->users()->pluck('users.id')->map(fn ($id): int => (int) $id)->values();

        return [
            'cash_register' => $cashRegister,
            'users' => $this->cashRegisterRepository->activeUsers()
                ->concat($cashRegister->users()->get())
                ->unique('id')->sortBy('name')->values(),
            'assigned_user_ids' => $assignedUserIds,
        ];
    }

    /** @param list<string> $encryptedUserIds */
    public function assignUsers(string $encryptedId, array $encryptedUserIds, User $actor): void
    {
        $cashRegister = $this->findByEncryptedId($encryptedId);
        $userIds = array_map(fn (string $userId): int => $this->decryptId($userId), $encryptedUserIds);

        if (count(array_unique($userIds)) !== count($userIds)) {
            throw ValidationException::withMessages(['user_encrypted_ids' => 'Un utilisateur ne peut être affecté qu’une seule fois.']);
        }
        $eligibleUserIds = $this->cashRegisterRepository->activeUserIds($userIds)
            ->merge($cashRegister->users()->whereIn('users.id', $userIds)->pluck('users.id'))
            ->unique();
        if ($eligibleUserIds->count() !== count($userIds)) {
            throw ValidationException::withMessages(['user_encrypted_ids' => 'La sélection contient un utilisateur inexistant ou inactif.']);
        }

        $this->cashRegisterRepository->syncUsers($cashRegister, $userIds, $actor->id);
    }

    private function decryptId(string $encryptedId): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['user_encrypted_ids' => 'La sélection contient un utilisateur invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['user_encrypted_ids' => 'La sélection contient un utilisateur invalide.']);
        }

        return (int) $id;
    }

    private function findByEncryptedId(string $encryptedId): CashRegister
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'La caisse sélectionnée est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'La caisse sélectionnée est invalide.']);
        }

        return $this->cashRegisterRepository->findByEncryptedId($encryptedId)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'La caisse sélectionnée est introuvable.']);
    }
}
