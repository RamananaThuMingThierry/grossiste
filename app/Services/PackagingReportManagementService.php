<?php

namespace App\Services;

use App\Interfaces\PackagingReportManagementInterface;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingReportManagementService
{
    public function __construct(private PackagingReportManagementInterface $packagingReportRepository) {}

    /** @param array<string, int|string> $filters */
    public function rows(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->packagingReportRepository->paginateRows($this->normalizeFilters($filters), $perPage);
    }

    /** @param array<string, int|string> $filters
     * @return array{packagings: int, current_stock: int, inbound: int, losses: int, damaged: int, corrections: int}
     */
    public function summary(array $filters): array
    {
        return $this->packagingReportRepository->summary($this->normalizeFilters($filters));
    }

    /** @param array<string, int|string> $filters
     * @return LazyCollection<int, object>
     */
    public function exportRows(array $filters): LazyCollection
    {
        return $this->packagingReportRepository->exportRows($this->normalizeFilters($filters));
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function warehouseOptions(): Collection
    {
        return $this->packagingReportRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    /** @param array<string, int|string> $filters
     * @return array<string, int|string>
     */
    private function normalizeFilters(array $filters): array
    {
        if (isset($filters['warehouse_encrypted_id'])) {
            try {
                $warehouseId = Crypt::decryptString($filters['warehouse_encrypted_id']);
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

            $warehouse = $this->packagingReportRepository->activeWarehouseById((int) $warehouseId);

            if ($warehouse === null) {
                throw ValidationException::withMessages([
                    'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
                ]);
            }

            $filters['warehouse_id'] = $warehouse->id;
        }

        return $filters;
    }
}
