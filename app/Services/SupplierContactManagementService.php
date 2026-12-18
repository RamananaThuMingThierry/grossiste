<?php

namespace App\Services;

use App\Interfaces\SupplierContactManagementInterface;
use App\Interfaces\SupplierManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierContact;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierContactManagementService
{
    public function __construct(
        private SupplierContactManagementInterface $contactRepository,
        private SupplierManagementInterface $supplierRepository,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(string $encryptedSupplierId, array $data): SupplierContact
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $attributes = $this->prepareAttributes($data);

        return DB::transaction(function () use ($supplier, $attributes): SupplierContact {
            $hasPrimaryContact = $this->contactRepository->primaryContactForSupplier($supplier) !== null;
            $attributes['is_primary'] = $attributes['is_active']
                && ($attributes['is_primary'] || ! $hasPrimaryContact);

            if ($attributes['is_primary']) {
                $this->clearOtherPrimaryContacts($supplier);
            }

            return $this->contactRepository->createSupplierContact($supplier, $attributes);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedSupplierId, string $encryptedContactId, array $data): SupplierContact
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $contact = $this->findContact($supplier, $encryptedContactId);
        $attributes = $this->prepareAttributes($data);

        return DB::transaction(function () use ($supplier, $contact, $attributes): SupplierContact {
            if ($attributes['is_primary']) {
                $this->clearOtherPrimaryContacts($supplier, $contact->id);
            }

            return $this->contactRepository->updateSupplierContact($contact, $attributes);
        });
    }

    public function delete(string $encryptedSupplierId, string $encryptedContactId): void
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $contact = $this->findContact($supplier, $encryptedContactId);

        DB::transaction(function () use ($supplier, $contact): void {
            if ($contact->is_primary) {
                $nextPrimary = $this->contactRepository->anotherActiveContact($supplier, (int) $contact->id);
                if ($nextPrimary !== null) {
                    $this->contactRepository->updateSupplierContact($nextPrimary, ['is_primary' => true]);
                }
            }

            $this->contactRepository->deleteSupplierContact($contact);
        });
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data): array
    {
        $isActive = (bool) $data['is_active'];

        return [
            'first_name' => $data['first_name'] ?? null,
            'last_name' => trim($data['last_name']),
            'position' => $data['position'] ?? null,
            'phone' => $data['phone'] ?? null,
            'secondary_phone' => $data['secondary_phone'] ?? null,
            'email' => $data['email'] ?? null,
            'is_primary' => $isActive && (bool) $data['is_primary'],
            'is_active' => $isActive,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function clearOtherPrimaryContacts(Supplier $supplier, ?int $ignoreId = null): void
    {
        $primaryContact = $this->contactRepository->primaryContactForSupplier($supplier, $ignoreId);

        if ($primaryContact !== null) {
            $this->contactRepository->updateSupplierContact($primaryContact, ['is_primary' => false]);
        }
    }

    private function findSupplier(string $encryptedSupplierId): Supplier
    {
        $supplierId = $this->decryptId($encryptedSupplierId, 'supplier_encrypted_id');

        return $this->supplierRepository->supplierById($supplierId)
            ?? throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est introuvable.']);
    }

    private function findContact(Supplier $supplier, string $encryptedContactId): SupplierContact
    {
        $contactId = $this->decryptId($encryptedContactId, 'contact_encrypted_id');

        return $this->contactRepository->contactForSupplier($supplier, $contactId)
            ?? throw ValidationException::withMessages(['contact_encrypted_id' => 'Le contact sélectionné est introuvable pour ce fournisseur.']);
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
