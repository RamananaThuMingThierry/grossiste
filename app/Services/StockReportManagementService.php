<?php

namespace App\Services;

use App\Interfaces\StockReportManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class StockReportManagementService
{
    public function __construct(private StockReportManagementInterface $repository) {}

    /** @param array<string, string|int> $filters @return array{rows: LengthAwarePaginator, summary: array<string, int|float>, timeline: Collection<int, object>, warehouses: Collection<int, object>, top_products: Collection<int, object>, inventory: array<string, int|float>, warehouse_options: Collection<int, array{encrypted_id: string, code: string, name: string}>} */
    public function report(array $filters, int $perPage): array
    {
        $filters = $this->normalizeFilters($filters);

        return [
            'rows' => $this->repository->paginateStockRows($filters, $perPage),
            'summary' => $this->repository->stockSummary($filters),
            'timeline' => $this->repository->movementTimeline($filters),
            'warehouses' => $this->repository->warehouseSummary($filters),
            'top_products' => $this->repository->topProducts($filters, 10),
            'inventory' => $this->repository->inventorySummary($filters),
            'warehouse_options' => $this->warehouseOptions(),
        ];
    }

    /** @param array<string, string|int> $filters @return array<string, string|int> */
    private function normalizeFilters(array $filters): array
    {
        if (isset($filters['warehouse_encrypted_id']) && $filters['warehouse_encrypted_id'] !== '') {
            try {
                $warehouseId = Crypt::decryptString($filters['warehouse_encrypted_id']);
            } catch (DecryptException) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.']);
            }

            if (! ctype_digit($warehouseId)) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.']);
            }

            $warehouse = $this->repository->activeWarehouseById((int) $warehouseId);
            if ($warehouse === null) {
                throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.']);
            }

            $filters['warehouse_id'] = $warehouse->id;
        }

        return $filters;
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
}
