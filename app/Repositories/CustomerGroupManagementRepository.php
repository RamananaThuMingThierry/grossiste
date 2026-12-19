<?php

namespace App\Repositories;

use App\Interfaces\CustomerGroupManagementInterface;
use App\Models\CustomerGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerGroupManagementRepository implements CustomerGroupManagementInterface
{
    public function paginateCustomerGroups(array $filters, int $perPage): LengthAwarePaginator
    {
        return CustomerGroup::query()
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

    public function customerGroupById(int $id, bool $withTrashed = false): ?CustomerGroup
    {
        $query = CustomerGroup::query()->withCount('customers');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return CustomerGroup::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function hasCustomers(CustomerGroup $customerGroup): bool
    {
        return $customerGroup->customers()->exists();
    }

    public function createCustomerGroup(array $attributes): CustomerGroup
    {
        return CustomerGroup::query()->create($attributes)->loadCount('customers');
    }

    public function updateCustomerGroup(CustomerGroup $customerGroup, array $attributes): CustomerGroup
    {
        $customerGroup->fill($attributes)->save();

        return $customerGroup->loadCount('customers');
    }

    public function deleteCustomerGroup(CustomerGroup $customerGroup): void
    {
        $customerGroup->delete();
    }

    public function restoreCustomerGroup(CustomerGroup $customerGroup): CustomerGroup
    {
        $customerGroup->restore();

        return $customerGroup->loadCount('customers');
    }
}
