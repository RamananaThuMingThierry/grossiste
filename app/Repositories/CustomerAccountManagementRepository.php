<?php

namespace App\Repositories;

use App\Interfaces\CustomerAccountManagementInterface;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAccountManagementRepository implements CustomerAccountManagementInterface
{
    public function accountsForCustomer(Customer $customer): array
    {
        return $customer->accounts()->with(['movements' => fn (HasMany $query) => $query->with('creator')->latest('occurred_at')->latest('id')])->orderBy('currency')->get()->all();
    }

    public function accountForCustomer(Customer $customer, int $accountId, bool $lock = false): ?CustomerAccount
    {
        $query = $customer->accounts()->whereKey($accountId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function createAccount(Customer $customer, array $attributes): CustomerAccount
    {
        return $customer->accounts()->create($attributes);
    }

    public function updateAccount(CustomerAccount $account, array $attributes): CustomerAccount
    {
        $account->fill($attributes)->save();

        return $account->refresh();
    }

    public function createMovement(CustomerAccount $account, array $attributes): CustomerAccountMovement
    {
        return $account->movements()->create($attributes);
    }
}
