<?php

namespace App\Services;

use App\Enums\CashDenominationType;
use App\Interfaces\CashDenominationManagementInterface;
use App\Models\CashDenomination;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashDenominationManagementService
{
    public function __construct(private CashDenominationManagementInterface $repository) {}

    /** @return Collection<int, CashDenomination> */
    public function all(): Collection
    {
        return $this->repository->all();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CashDenomination
    {
        return $this->repository->create($this->prepareAttributes($data));
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedId, array $data): CashDenomination
    {
        $cashDenomination = $this->findByEncryptedId($encryptedId);

        return $this->repository->update($cashDenomination, $this->prepareAttributes($data, $cashDenomination));
    }

    public function delete(string $encryptedId): void
    {
        $cashDenomination = $this->findByEncryptedId($encryptedId);
        if ($this->repository->hasCountItems($cashDenomination)) {
            throw ValidationException::withMessages(['encrypted_id' => 'Cette dénomination est utilisée dans des comptages. Désactivez-la pour préserver l’historique.']);
        }

        $this->repository->delete($cashDenomination);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?CashDenomination $cashDenomination = null): array
    {
        $currency = mb_strtoupper(trim($data['currency']));
        $value = number_format((float) $data['value'], 2, '.', '');
        $type = CashDenominationType::from($data['type']);
        if ($this->repository->combinationExists($currency, $value, $type->value, $cashDenomination?->id)) {
            throw ValidationException::withMessages(['value' => 'Une dénomination de même valeur et de même type existe déjà pour cette devise.']);
        }

        return ['currency' => $currency, 'name' => trim($data['name']), 'value' => $value, 'type' => $type, 'is_active' => (bool) $data['is_active'], 'sort_order' => (int) $data['sort_order']];
    }

    private function findByEncryptedId(string $encryptedId): CashDenomination
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'La dénomination sélectionnée est invalide.']);
        }
        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'La dénomination sélectionnée est invalide.']);
        }

        return $this->repository->find((int) $id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'La dénomination sélectionnée est introuvable.']);
    }
}
