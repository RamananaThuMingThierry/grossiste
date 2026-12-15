<?php

namespace App\Services;

use App\Enums\PackagingAlertSeverity;
use App\Enums\PackagingAlertType;
use App\Interfaces\PackagingAlertManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingAlertManagementService
{
    public function __construct(private PackagingAlertManagementInterface $packagingAlertRepository) {}

    /** @param array<string, int|string> $filters */
    public function alerts(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            $warehouseId = $this->decryptWarehouseId($filters['warehouse_encrypted_id']);

            if ($this->packagingAlertRepository->activeWarehouseById($warehouseId) === null) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouseId;
        }

        return $this->packagingAlertRepository->paginateAlerts($filters, $perPage);
    }

    /** @param array<string, int|string> $filters
     * @return array{total: int, critical: int, warning: int, info: int}
     */
    public function summary(array $filters): array
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            $warehouseId = $this->decryptWarehouseId($filters['warehouse_encrypted_id']);

            if ($this->packagingAlertRepository->activeWarehouseById($warehouseId) === null) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouseId;
        }

        return $this->packagingAlertRepository->alertSummary($filters);
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function warehouseOptions(): Collection
    {
        return $this->packagingAlertRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    /** @return list<array{value: string, label: string}> */
    public function typeOptions(): array
    {
        return array_map(fn (PackagingAlertType $type): array => [
            'value' => $type->value,
            'label' => $type->label(),
        ], PackagingAlertType::cases());
    }

    /** @return list<array{value: string, label: string}> */
    public function severityOptions(): array
    {
        return array_map(fn (PackagingAlertSeverity $severity): array => [
            'value' => $severity->value,
            'label' => $severity->label(),
        ], PackagingAlertSeverity::cases());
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
