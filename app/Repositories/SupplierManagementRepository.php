<?php

namespace App\Repositories;

use App\Interfaces\SupplierManagementInterface;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SupplierManagementRepository implements SupplierManagementInterface
{
    public function paginateSuppliers(array $filters, int $perPage): LengthAwarePaginator
    {
        return Supplier::query()
            ->with(['primaryContact', 'primaryAddress'])
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('legal_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function supplierById(int $id, bool $withTrashed = false): ?Supplier
    {
        $query = Supplier::query()->with(['primaryContact', 'primaryAddress']);

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function supplierDetailsById(int $id): ?Supplier
    {
        return Supplier::query()
            ->with(['contacts', 'addresses', 'documents'])
            ->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Supplier::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createSupplier(array $attributes): Supplier
    {
        return Supplier::query()->create($attributes);
    }

    public function updateSupplier(Supplier $supplier, array $attributes): Supplier
    {
        $supplier->fill($attributes)->save();

        return $supplier->refresh()->load(['primaryContact', 'primaryAddress']);
    }

    public function syncPrimaryContact(Supplier $supplier, array $attributes): void
    {
        if (! filled($attributes['last_name'] ?? null)) {
            return;
        }

        $contact = $supplier->primaryContact()->firstOrNew();
        $contact->fill([...$attributes, 'is_primary' => true, 'is_active' => true]);
        $supplier->primaryContact()->save($contact);
    }

    public function syncPrimaryAddress(Supplier $supplier, array $attributes): void
    {
        if (! filled($attributes['address'] ?? null)) {
            return;
        }

        $address = $supplier->primaryAddress()->firstOrNew();
        $address->fill([...$attributes, 'is_primary' => true, 'is_active' => true]);
        $supplier->primaryAddress()->save($address);
    }

    public function deleteSupplier(Supplier $supplier): void
    {
        $supplier->delete();
    }

    public function restoreSupplier(Supplier $supplier): Supplier
    {
        $supplier->restore();

        return $supplier->refresh()->load(['primaryContact', 'primaryAddress']);
    }
}
