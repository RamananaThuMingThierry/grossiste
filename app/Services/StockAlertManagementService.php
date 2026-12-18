<?php

namespace App\Services;

use App\Enums\StockAlertSeverity;
use App\Enums\StockAlertType;
use App\Interfaces\StockAlertManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class StockAlertManagementService
{
    public function __construct(private StockAlertManagementInterface $repository) {}

    /** @param array<string, mixed> $filters @return array{alerts: LengthAwarePaginator, summary: array{total: int, critical: int, warning: int, info: int}, warehouses: Collection, types: list<array{value: string, label: string}>, severities: list<array{value: string, label: string}>} */
    public function index(array $filters, int $perPage): array
    {
        if (isset($filters['warehouse_encrypted_id']) && $filters['warehouse_encrypted_id'] !== '') {
            $warehouseId = $this->decryptWarehouseId($filters['warehouse_encrypted_id']);
            if ($this->repository->activeWarehouseById($warehouseId) === null) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.']);
            }
            $filters['warehouse_id'] = $warehouseId;
            unset($filters['warehouse_encrypted_id']);
        }

        return [
            'alerts' => $this->repository->paginateAlerts($filters, $perPage),
            'summary' => $this->repository->alertSummary($filters),
            'warehouses' => $this->warehouseOptions(),
            'types' => array_map(fn (StockAlertType $type): array => ['value' => $type->value, 'label' => $type->label()], [
                StockAlertType::LOW_STOCK,
                StockAlertType::OUT_OF_STOCK,
                StockAlertType::OVERSTOCK,
                StockAlertType::DAMAGED_STOCK,
            ]),
            'severities' => array_map(fn (StockAlertSeverity $severity): array => ['value' => $severity->value, 'label' => $severity->label()], StockAlertSeverity::cases()),
        ];
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    private function warehouseOptions(): Collection
    {
        return $this->repository->activeWarehouses()->map(fn (Warehouse $warehouse): array => [
            'encrypted_id' => $warehouse->encrypted_id,
            'code' => $warehouse->code,
            'name' => $warehouse->name,
        ])->values();
    }

    private function decryptWarehouseId(string $encryptedId): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
