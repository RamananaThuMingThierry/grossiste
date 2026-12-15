<?php

namespace App\Services;

use App\Interfaces\UnitManagementInterface;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class UnitManagementService
{
    public function __construct(private UnitManagementInterface $unitRepository) {}

    /** @param array<string, mixed> $filters */
    public function units(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->unitRepository->paginateUnits($filters, $perPage);
    }

    /** @param array<string, mixed> $data */
    public function createUnit(array $data): Unit
    {
        return $this->unitRepository->createUnit($this->prepareAttributes($data));
    }

    /** @param array<string, mixed> $data */
    public function updateUnit(string $encryptedId, array $data): Unit
    {
        $unit = $this->findUnit($encryptedId);

        return $this->unitRepository->updateUnit($unit, $this->prepareAttributes($data, $unit));
    }

    public function deleteUnit(string $encryptedId): void
    {
        $this->unitRepository->deleteUnit($this->findUnit($encryptedId));
    }

    public function restoreUnit(string $encryptedId): Unit
    {
        $unit = $this->findUnit($encryptedId, true);

        if (! $unit->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cette unité n’est pas supprimée.',
            ]);
        }

        return $this->unitRepository->restoreUnit($unit);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Unit $unit = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->unitRepository->codeExists($code, $unit?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'symbol' => trim($data['symbol']),
            'description' => $data['description'] ?? null,
            'allows_decimal' => (bool) $data['allows_decimal'],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function findUnit(string $encryptedId, bool $withTrashed = false): Unit
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return $this->unitRepository->unitById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'L’unité sélectionnée est introuvable.',
            ]);
    }
}
