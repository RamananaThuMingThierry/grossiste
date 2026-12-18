<?php

namespace App\Interfaces;

use App\Models\Supplier;
use App\Models\SupplierAddress;

interface SupplierAddressManagementInterface
{
    public function addressForSupplier(Supplier $supplier, int $addressId): ?SupplierAddress;

    public function primaryAddressForSupplier(Supplier $supplier, ?int $ignoreId = null): ?SupplierAddress;

    public function anotherActiveAddress(Supplier $supplier, int $ignoreId): ?SupplierAddress;

    /** @param array<string, mixed> $attributes */
    public function createSupplierAddress(Supplier $supplier, array $attributes): SupplierAddress;

    /** @param array<string, mixed> $attributes */
    public function updateSupplierAddress(SupplierAddress $address, array $attributes): SupplierAddress;

    public function deleteSupplierAddress(SupplierAddress $address): void;
}
