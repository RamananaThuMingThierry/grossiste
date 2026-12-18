<?php

namespace App\Services;

use App\Interfaces\SupplierManagementInterface;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierManagementService
{
    public function __construct(private SupplierManagementInterface $supplierRepository) {}

    /** @param array<string, mixed> $filters */
    public function suppliers(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->supplierRepository->paginateSuppliers($filters, $perPage);
    }

    public function supplierDetails(string $encryptedId): Supplier
    {
        $id = $this->decryptSupplierId($encryptedId);

        return $this->supplierRepository->supplierDetailsById($id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le fournisseur sélectionné est introuvable.']);
    }

    /** @param array<string, mixed> $data */
    public function createSupplier(array $data, int $actorId): Supplier
    {
        return DB::transaction(function () use ($data, $actorId): Supplier {
            $supplier = $this->supplierRepository->createSupplier([
                ...$this->prepareAttributes($data),
                'created_by' => $actorId,
            ]);

            $this->supplierRepository->syncPrimaryContact($supplier, $data['primary_contact'] ?? []);
            $this->supplierRepository->syncPrimaryAddress($supplier, $data['primary_address'] ?? []);

            return $supplier->load(['primaryContact', 'primaryAddress']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateSupplier(string $encryptedId, array $data): Supplier
    {
        $supplier = $this->findSupplier($encryptedId);
        $attributes = $this->prepareAttributes($data, $supplier);

        return DB::transaction(function () use ($supplier, $attributes, $data): Supplier {
            $updatedSupplier = $this->supplierRepository->updateSupplier($supplier, $attributes);
            $this->supplierRepository->syncPrimaryContact($updatedSupplier, $data['primary_contact'] ?? []);
            $this->supplierRepository->syncPrimaryAddress($updatedSupplier, $data['primary_address'] ?? []);

            return $updatedSupplier->load(['primaryContact', 'primaryAddress']);
        });
    }

    public function deleteSupplier(string $encryptedId): void
    {
        $this->supplierRepository->deleteSupplier($this->findSupplier($encryptedId));
    }

    public function restoreSupplier(string $encryptedId): Supplier
    {
        $supplier = $this->findSupplier($encryptedId, true);

        if (! $supplier->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Ce fournisseur n’est pas archivé.',
            ]);
        }

        return $this->supplierRepository->restoreSupplier($supplier);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Supplier $supplier = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->supplierRepository->codeExists($code, $supplier?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code fournisseur est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'legal_name' => $data['legal_name'] ?? null,
            'type' => $data['type'],
            'nif' => $data['nif'] ?? null,
            'stat' => $data['stat'] ?? null,
            'rcs' => $data['rcs'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'currency' => mb_strtoupper($data['currency'] ?? 'MGA'),
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function findSupplier(string $encryptedId, bool $withTrashed = false): Supplier
    {
        $id = $this->decryptSupplierId($encryptedId);

        return $this->supplierRepository->supplierById($id, $withTrashed)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le fournisseur sélectionné est introuvable.']);
    }

    private function decryptSupplierId(string $encryptedId): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
