<?php

namespace App\Services;

use App\Interfaces\PackagingTypeManagementInterface;
use App\Models\PackagingType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingTypeManagementService
{
    public function __construct(private PackagingTypeManagementInterface $packagingTypeRepository) {}

    /** @param array<string, mixed> $filters */
    public function packagingTypes(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->packagingTypeRepository->paginatePackagingTypes($filters, $perPage);
    }

    /** @param array<string, mixed> $data */
    public function createPackagingType(array $data): PackagingType
    {
        return $this->packagingTypeRepository->createPackagingType($this->prepareAttributes($data));
    }

    /** @param array<string, mixed> $data */
    public function updatePackagingType(string $encryptedId, array $data): PackagingType
    {
        $packagingType = $this->findPackagingType($encryptedId);

        return $this->packagingTypeRepository->updatePackagingType(
            $packagingType,
            $this->prepareAttributes($data, $packagingType),
        );
    }

    public function deletePackagingType(string $encryptedId): void
    {
        $this->packagingTypeRepository->deletePackagingType($this->findPackagingType($encryptedId));
    }

    public function restorePackagingType(string $encryptedId): PackagingType
    {
        $packagingType = $this->findPackagingType($encryptedId, true);

        if (! $packagingType->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Ce type d’emballage n’est pas supprimé.',
            ]);
        }

        return $this->packagingTypeRepository->restorePackagingType($packagingType);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?PackagingType $packagingType = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->packagingTypeRepository->codeExists($code, $packagingType?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_reusable' => (bool) $data['is_reusable'],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function findPackagingType(string $encryptedId, bool $withTrashed = false): PackagingType
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return $this->packagingTypeRepository->packagingTypeById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'Le type d’emballage sélectionné est introuvable.',
            ]);
    }
}
