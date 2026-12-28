<?php

namespace App\Services;

use App\Enums\CashMovementDirection;
use App\Interfaces\CashMovementTypeManagementInterface;
use App\Models\CashMovementType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashMovementTypeManagementService
{
    public function __construct(private CashMovementTypeManagementInterface $repository) {}

    /** @return Collection<int, CashMovementType> */
    public function all(): Collection
    {
        return $this->repository->all();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CashMovementType
    {
        return $this->repository->create($this->prepareAttributes($data));
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedId, array $data): CashMovementType
    {
        $cashMovementType = $this->findByEncryptedId($encryptedId);
        if ($cashMovementType->is_system && (
            mb_strtoupper(trim($data['code'])) !== $cashMovementType->code
            || $data['direction'] !== $cashMovementType->direction->value
        )) {
            throw ValidationException::withMessages(['code' => 'Le code et le sens d’un type système ne peuvent pas être modifiés.']);
        }

        return $this->repository->update($cashMovementType, $this->prepareAttributes($data, $cashMovementType));
    }

    public function delete(string $encryptedId): void
    {
        $cashMovementType = $this->findByEncryptedId($encryptedId);
        if ($cashMovementType->is_system) {
            throw ValidationException::withMessages(['encrypted_id' => 'Un type système ne peut pas être supprimé.']);
        }

        $this->repository->delete($cashMovementType);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?CashMovementType $cashMovementType = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->repository->codeExists($code, $cashMovementType?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'direction' => CashMovementDirection::from($data['direction']),
            'description' => $data['description'] ?? null,
            'requires_reason' => (bool) $data['requires_reason'],
            'requires_attachment' => (bool) $data['requires_attachment'],
            'is_active' => (bool) $data['is_active'],
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    private function findByEncryptedId(string $encryptedId): CashMovementType
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le type de mouvement sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le type de mouvement sélectionné est invalide.']);
        }

        return $this->repository->find((int) $id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le type de mouvement sélectionné est introuvable.']);
    }
}
