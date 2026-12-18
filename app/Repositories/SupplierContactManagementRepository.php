<?php

namespace App\Repositories;

use App\Interfaces\SupplierContactManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierContact;

class SupplierContactManagementRepository implements SupplierContactManagementInterface
{
    public function contactForSupplier(Supplier $supplier, int $contactId): ?SupplierContact
    {
        return $supplier->contacts()->find($contactId);
    }

    public function primaryContactForSupplier(Supplier $supplier, ?int $ignoreId = null): ?SupplierContact
    {
        return $supplier->contacts()
            ->where('is_primary', true)
            ->where('is_active', true)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }

    public function anotherActiveContact(Supplier $supplier, int $ignoreId): ?SupplierContact
    {
        return $supplier->contacts()
            ->where('is_active', true)
            ->whereKeyNot($ignoreId)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();
    }

    public function createSupplierContact(Supplier $supplier, array $attributes): SupplierContact
    {
        return $supplier->contacts()->create($attributes);
    }

    public function updateSupplierContact(SupplierContact $contact, array $attributes): SupplierContact
    {
        $contact->fill($attributes)->save();

        return $contact->refresh();
    }

    public function deleteSupplierContact(SupplierContact $contact): void
    {
        $contact->delete();
    }
}
