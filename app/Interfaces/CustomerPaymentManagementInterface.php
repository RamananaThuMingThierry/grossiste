<?php

namespace App\Interfaces;

use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\PaymentMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CustomerPaymentManagementInterface
{
    public function paginatePayments(array $filters, int $perPage): LengthAwarePaginator;

    public function paymentById(int $id): ?CustomerPayment;

    public function lockPaymentById(int $id): ?CustomerPayment;

    public function activeCustomers(): Collection;

    public function activePaymentMethods(): Collection;

    public function validatedInvoicesForCustomer(int $customerId, string $currency): Collection;

    public function invoiceForAllocation(int $id, bool $lock = false): ?CustomerInvoice;

    public function validatedAllocatedAmount(int $invoiceId): float;

    public function customerExists(int $id): bool;

    public function paymentMethodById(int $id): ?PaymentMethod;

    public function createPayment(array $attributes, array $allocations): CustomerPayment;

    public function updatePayment(CustomerPayment $payment, array $attributes, array $allocations): CustomerPayment;

    public function savePayment(CustomerPayment $payment): CustomerPayment;
}
