<?php

namespace App\Services;

use App\Interfaces\PackagingMovementManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingMovementManagementService
{
    public function __construct(private PackagingMovementManagementInterface $packagingMovementRepository) {}

    /** @param array<string, int|string> $filters */
    public function movements(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            $warehouseId = $this->decryptWarehouseId($filters['warehouse_encrypted_id']);

            if (! $this->packagingMovementRepository->activeWarehouseExists($warehouseId)) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouseId;
        }

        return $this->packagingMovementRepository->paginateMovements($filters, $perPage);
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function warehouseOptions(): Collection
    {
        return $this->packagingMovementRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    private function decryptWarehouseId(string $encryptedId): int
    {
        try {
            $warehouseId = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($warehouseId)) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.',
            ]);
        }

        return (int) $warehouseId;
    }
}
