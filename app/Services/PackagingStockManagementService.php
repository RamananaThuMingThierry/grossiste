<?php

namespace App\Services;

use App\Interfaces\PackagingStockManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingStockManagementService
{
    public function __construct(private PackagingStockManagementInterface $packagingStockRepository) {}

    /** @param array{search?: string, warehouse_encrypted_id?: string} $filters */
    public function stocks(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            $warehouseId = $this->decryptWarehouseId($filters['warehouse_encrypted_id']);

            if (! $this->packagingStockRepository->activeWarehouseExists($warehouseId)) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouseId;
        }

        return $this->packagingStockRepository->paginateStocks($filters, $perPage);
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function warehouseOptions(): Collection
    {
        return $this->packagingStockRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    /** @return array{full: int, empty: int, damaged: int, low_stock: int} */
    public function summary(?string $encryptedWarehouseId): array
    {
        $warehouseId = $encryptedWarehouseId === null
            ? null
            : $this->decryptWarehouseId($encryptedWarehouseId);

        if ($warehouseId !== null && ! $this->packagingStockRepository->activeWarehouseExists($warehouseId)) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
            ]);
        }

        return $this->packagingStockRepository->stockSummary($warehouseId);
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
