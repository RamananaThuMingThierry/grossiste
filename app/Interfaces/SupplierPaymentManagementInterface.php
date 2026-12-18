<?php

namespace App\Interfaces;

use App\Models\PaymentMethod;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SupplierPaymentManagementInterface
{
    public function paginatePayments(array $filters, int $perPage): LengthAwarePaginator;

    public function paymentById(int $id): ?SupplierPayment;

    public function lockPaymentById(int $id): ?SupplierPayment;

    public function activeSuppliers(): Collection;

    public function activePaymentMethods(): Collection;

    public function paymentMethodById(int $id): ?PaymentMethod;

    public function validatedInvoicesForSupplier(int $supplierId, string $currency): Collection;

    public function invoiceForAllocation(int $id, bool $lock = false): ?SupplierInvoice;

    public function validatedAllocatedAmount(int $invoiceId, ?int $excludePaymentId = null): float;

    public function validatedCreditedAmount(int $invoiceId): float;

    public function supplierExists(int $id): bool;

    public function createPayment(array $attributes, array $allocations): SupplierPayment;

    public function updatePayment(SupplierPayment $payment, array $attributes, array $allocations): SupplierPayment;

    public function savePayment(SupplierPayment $payment): SupplierPayment;
}
