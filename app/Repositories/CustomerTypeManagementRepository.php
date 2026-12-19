<?php

namespace App\Repositories;

use App\Interfaces\CustomerTypeManagementInterface;
use App\Models\CustomerType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerTypeManagementRepository implements CustomerTypeManagementInterface
{
    public function paginateCustomerTypes(array $filters, int $perPage): LengthAwarePaginator
    {
        return CustomerType::query()
            ->withCount('customers')
            ->when($filters['trashed'] ?? false, fn (Builder $query): Builder => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'sort_order', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function customerTypeById(int $id, bool $withTrashed = false): ?CustomerType
    {
        $query = CustomerType::query()->withCount('customers');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return CustomerType::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function hasCustomers(CustomerType $customerType): bool
    {
        return $customerType->customers()->exists();
    }

    public function createCustomerType(array $attributes): CustomerType
    {
        return CustomerType::query()->create($attributes)->loadCount('customers');
    }

    public function updateCustomerType(CustomerType $customerType, array $attributes): CustomerType
    {
        $customerType->fill($attributes)->save();

        return $customerType->loadCount('customers');
    }

    public function deleteCustomerType(CustomerType $customerType): void
    {
        $customerType->delete();
    }

    public function restoreCustomerType(CustomerType $customerType): CustomerType
    {
        $customerType->restore();

        return $customerType->loadCount('customers');
    }
}
