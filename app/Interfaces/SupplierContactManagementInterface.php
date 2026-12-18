<?php

namespace App\Interfaces;

use App\Models\Supplier;
use App\Models\SupplierContact;

interface SupplierContactManagementInterface
{
    public function contactForSupplier(Supplier $supplier, int $contactId): ?SupplierContact;

    public function primaryContactForSupplier(Supplier $supplier, ?int $ignoreId = null): ?SupplierContact;

    public function anotherActiveContact(Supplier $supplier, int $ignoreId): ?SupplierContact;

    /** @param array<string, mixed> $attributes */
    public function createSupplierContact(Supplier $supplier, array $attributes): SupplierContact;

    /** @param array<string, mixed> $attributes */
    public function updateSupplierContact(SupplierContact $contact, array $attributes): SupplierContact;

    public function deleteSupplierContact(SupplierContact $contact): void;
}
