<?php

namespace App\Repositories;

use App\Interfaces\PaymentMethodManagementInterface;
use App\Models\PaymentMethod;
use Illuminate\Support\Collection;

class PaymentMethodManagementRepository implements PaymentMethodManagementInterface
{
    public function allPaymentMethods(): Collection
    {
        return PaymentMethod::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    public function paymentMethodById(int $id): ?PaymentMethod
    {
        return PaymentMethod::query()->find($id);
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return PaymentMethod::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createPaymentMethod(array $attributes): PaymentMethod
    {
        return PaymentMethod::query()->create($attributes);
    }

    public function updatePaymentMethod(PaymentMethod $paymentMethod, array $attributes): PaymentMethod
    {
        $paymentMethod->fill($attributes)->save();

        return $paymentMethod->refresh();
    }

    public function deletePaymentMethod(PaymentMethod $paymentMethod): void
    {
        $paymentMethod->delete();
    }
}
