<?php

namespace App\Repositories;

use App\Interfaces\CustomerManagementInterface;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerManagementRepository implements CustomerManagementInterface
{
    public function paginateCustomers(array $filters, int $perPage): LengthAwarePaginator
    {
        return Customer::query()
            ->with(['customerType', 'customerGroup'])
            ->withCount(['contacts', 'addresses'])
            ->withSum('accounts', 'balance')
            ->when($filters['trashed'] ?? false, fn (Builder $query): Builder => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['customer_type_code'] ?? '', fn (Builder $query, string $code): Builder => $query->whereHas('customerType', fn (Builder $query): Builder => $query->where('code', $code)))
            ->when($filters['customer_group_code'] ?? '', fn (Builder $query, string $code): Builder => $query->whereHas('customerGroup', fn (Builder $query): Builder => $query->where('code', $code)))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('legal_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nif', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function customerById(int $id, bool $withTrashed = false): ?Customer
    {
        $query = Customer::query()
            ->with(['customerType', 'customerGroup'])
            ->withCount(['contacts', 'addresses'])
            ->withSum('accounts', 'balance');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function customerTypeById(int $id): ?CustomerType
    {
        return CustomerType::query()->where('is_active', true)->find($id);
    }

    public function customerGroupById(int $id): ?CustomerGroup
    {
        return CustomerGroup::query()->where('is_active', true)->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Customer::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function options(): array
    {
        return [
            'types' => CustomerType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (CustomerType $type): array => [
                    'encrypted_id' => $type->encrypted_id,
                    'code' => $type->code,
                    'name' => $type->name,
                ])->all(),
            'groups' => CustomerGroup::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (CustomerGroup $group): array => [
                    'encrypted_id' => $group->encrypted_id,
                    'code' => $group->code,
                    'name' => $group->name,
                ])->all(),
        ];
    }

    public function createCustomer(array $attributes): Customer
    {
        return Customer::query()->create($attributes)->load(['customerType', 'customerGroup'])->loadCount(['contacts', 'addresses'])->loadSum('accounts', 'balance');
    }

    public function updateCustomer(Customer $customer, array $attributes): Customer
    {
        $customer->fill($attributes)->save();

        return $customer->load(['customerType', 'customerGroup'])->loadCount(['contacts', 'addresses'])->loadSum('accounts', 'balance');
    }

    public function deleteCustomer(Customer $customer): void
    {
        $customer->delete();
    }

    public function restoreCustomer(Customer $customer): Customer
    {
        $customer->restore();

        return $customer->load(['customerType', 'customerGroup'])->loadCount(['contacts', 'addresses'])->loadSum('accounts', 'balance');
    }
}
