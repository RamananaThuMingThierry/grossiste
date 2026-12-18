<?php

namespace App\Repositories;

use App\Interfaces\SupplierAddressManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierAddress;

class SupplierAddressManagementRepository implements SupplierAddressManagementInterface
{
    public function addressForSupplier(Supplier $supplier, int $addressId): ?SupplierAddress
    {
        return $supplier->addresses()->find($addressId);
    }

    public function primaryAddressForSupplier(Supplier $supplier, ?int $ignoreId = null): ?SupplierAddress
    {
        return $supplier->addresses()
            ->where('is_primary', true)
            ->where('is_active', true)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }

    public function anotherActiveAddress(Supplier $supplier, int $ignoreId): ?SupplierAddress
    {
        return $supplier->addresses()
            ->where('is_active', true)
            ->whereKeyNot($ignoreId)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();
    }

    public function createSupplierAddress(Supplier $supplier, array $attributes): SupplierAddress
    {
        return $supplier->addresses()->create($attributes);
    }

    public function updateSupplierAddress(SupplierAddress $address, array $attributes): SupplierAddress
    {
        $address->fill($attributes)->save();

        return $address->refresh();
    }

    public function deleteSupplierAddress(SupplierAddress $address): void
    {
        $address->delete();
    }
}
