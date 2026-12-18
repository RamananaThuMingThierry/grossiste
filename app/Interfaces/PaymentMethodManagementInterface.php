<?php

namespace App\Interfaces;

use App\Models\PaymentMethod;
use Illuminate\Support\Collection;

interface PaymentMethodManagementInterface
{
    /** @return Collection<int, PaymentMethod> */
    public function allPaymentMethods(): Collection;

    public function paymentMethodById(int $id): ?PaymentMethod;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createPaymentMethod(array $attributes): PaymentMethod;

    /** @param array<string, mixed> $attributes */
    public function updatePaymentMethod(PaymentMethod $paymentMethod, array $attributes): PaymentMethod;

    public function deletePaymentMethod(PaymentMethod $paymentMethod): void;
}
