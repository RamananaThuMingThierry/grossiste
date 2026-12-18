<?php

namespace App\Services;

use App\Interfaces\SupplierAddressManagementInterface;
use App\Interfaces\SupplierManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierAddress;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierAddressManagementService
{
    public function __construct(
        private SupplierAddressManagementInterface $addressRepository,
        private SupplierManagementInterface $supplierRepository,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(string $encryptedSupplierId, array $data): SupplierAddress
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $attributes = $this->prepareAttributes($data);

        return DB::transaction(function () use ($supplier, $attributes): SupplierAddress {
            $hasPrimaryAddress = $this->addressRepository->primaryAddressForSupplier($supplier) !== null;
            $attributes['is_primary'] = $attributes['is_active']
                && ($attributes['is_primary'] || ! $hasPrimaryAddress);

            if ($attributes['is_primary']) {
                $this->clearOtherPrimaryAddresses($supplier);
            }

            return $this->addressRepository->createSupplierAddress($supplier, $attributes);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedSupplierId, string $encryptedAddressId, array $data): SupplierAddress
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $address = $this->findAddress($supplier, $encryptedAddressId);
        $attributes = $this->prepareAttributes($data);

        return DB::transaction(function () use ($supplier, $address, $attributes): SupplierAddress {
            if ($attributes['is_primary']) {
                $this->clearOtherPrimaryAddresses($supplier, $address->id);
            }

            return $this->addressRepository->updateSupplierAddress($address, $attributes);
        });
    }

    public function delete(string $encryptedSupplierId, string $encryptedAddressId): void
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $address = $this->findAddress($supplier, $encryptedAddressId);

        DB::transaction(function () use ($supplier, $address): void {
            if ($address->is_primary) {
                $nextPrimary = $this->addressRepository->anotherActiveAddress($supplier, (int) $address->id);
                if ($nextPrimary !== null) {
                    $this->addressRepository->updateSupplierAddress($nextPrimary, ['is_primary' => true]);
                }
            }

            $this->addressRepository->deleteSupplierAddress($address);
        });
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data): array
    {
        $isActive = (bool) $data['is_active'];

        return [
            'label' => $data['label'] ?? null,
            'type' => $data['type'],
            'address' => trim($data['address']),
            'city' => $data['city'] ?? null,
            'district' => $data['district'] ?? null,
            'region' => $data['region'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'country' => trim($data['country'] ?? 'Madagascar'),
            'is_primary' => $isActive && (bool) $data['is_primary'],
            'is_active' => $isActive,
        ];
    }

    private function clearOtherPrimaryAddresses(Supplier $supplier, ?int $ignoreId = null): void
    {
        $primaryAddress = $this->addressRepository->primaryAddressForSupplier($supplier, $ignoreId);

        if ($primaryAddress !== null) {
            $this->addressRepository->updateSupplierAddress($primaryAddress, ['is_primary' => false]);
        }
    }

    private function findSupplier(string $encryptedSupplierId): Supplier
    {
        $supplierId = $this->decryptId($encryptedSupplierId, 'supplier_encrypted_id');

        return $this->supplierRepository->supplierById($supplierId)
            ?? throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est introuvable.']);
    }

    private function findAddress(Supplier $supplier, string $encryptedAddressId): SupplierAddress
    {
        $addressId = $this->decryptId($encryptedAddressId, 'address_encrypted_id');

        return $this->addressRepository->addressForSupplier($supplier, $addressId)
            ?? throw ValidationException::withMessages(['address_encrypted_id' => 'L’adresse sélectionnée est introuvable pour ce fournisseur.']);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
