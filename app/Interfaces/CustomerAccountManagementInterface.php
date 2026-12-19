<?php

namespace App\Interfaces;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;

interface CustomerAccountManagementInterface
{
    /** @return list<CustomerAccount> */
    public function accountsForCustomer(Customer $customer): array;

    public function accountForCustomer(Customer $customer, int $accountId, bool $lock = false): ?CustomerAccount;

    /** @param array<string, mixed> $attributes */
    public function createAccount(Customer $customer, array $attributes): CustomerAccount;

    /** @param array<string, mixed> $attributes */
    public function updateAccount(CustomerAccount $account, array $attributes): CustomerAccount;

    /** @param array<string, mixed> $attributes */
    public function createMovement(CustomerAccount $account, array $attributes): CustomerAccountMovement;
}
