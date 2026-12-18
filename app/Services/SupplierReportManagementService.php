<?php

namespace App\Services;

use App\Interfaces\SupplierReportManagementInterface;
use App\Models\Supplier;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;

class SupplierReportManagementService
{
    public function __construct(private SupplierReportManagementInterface $repository) {}

    /** @param array<string, int|string> $filters
     * @return array{rows: LengthAwarePaginator, summary: array<string, array<string, int|float|string>>, monthly: Collection<int, array<string, int|float|string>>, suppliers: Collection<int, array{encrypted_id: string, code: string, name: string}>}
     */
    public function report(array $filters, int $perPage): array
    {
        $filters = $this->normalizeFilters($filters);

        return [
            'rows' => $this->repository->paginateSupplierRows($filters, $perPage),
            'summary' => $this->repository->summary($filters),
            'monthly' => $this->repository->monthlyTotals($filters),
            'suppliers' => $this->supplierOptions(),
        ];
    }

    /** @param array<string, int|string> $filters
     * @return LazyCollection<int, object>
     */
    public function exportRows(array $filters): LazyCollection
    {
        return $this->repository->exportSupplierRows($this->normalizeFilters($filters));
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    private function supplierOptions(): Collection
    {
        return $this->repository->activeSuppliers()->map(fn (Supplier $supplier): array => [
            'encrypted_id' => $supplier->encrypted_id,
            'code' => $supplier->code,
            'name' => $supplier->name,
        ])->values();
    }

    /** @param array<string, int|string> $filters
     * @return array<string, int|string>
     */
    private function normalizeFilters(array $filters): array
    {
        if (isset($filters['supplier_encrypted_id']) && $filters['supplier_encrypted_id'] !== '') {
            try {
                $supplierId = Crypt::decryptString($filters['supplier_encrypted_id']);
            } catch (DecryptException) {
                throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est invalide.']);
            }

            if (! ctype_digit($supplierId) || ! $this->repository->activeSupplierExists((int) $supplierId)) {
                throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est introuvable ou inactif.']);
            }

            $filters['supplier_id'] = (int) $supplierId;
        }

        unset($filters['supplier_encrypted_id']);

        if (isset($filters['currency']) && $filters['currency'] !== '') {
            $filters['currency'] = strtoupper($filters['currency']);
        }

        return $filters;
    }
}
