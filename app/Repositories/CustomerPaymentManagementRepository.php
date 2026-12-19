<?php

namespace App\Repositories;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\CustomerPaymentStatus;
use App\Interfaces\CustomerPaymentManagementInterface;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\PaymentMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerPaymentManagementRepository implements CustomerPaymentManagementInterface
{
    public function paginatePayments(array $filters, int $perPage): LengthAwarePaginator
    {
        return CustomerPayment::query()->with(['customer:id,code,name', 'paymentMethod:id,code,name,type', 'createdBy:id,name', 'validatedBy:id,name'])->withCount('allocations')->withSum('allocations', 'amount')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['customer_id'] ?? null, fn (Builder $query, int $customerId): Builder => $query->where('customer_id', $customerId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('payment_date', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(fn (Builder $payment): Builder => $payment->where('reference', 'like', "%{$search}%")->orWhere('external_reference', 'like', "%{$search}%")->orWhereHas('customer', fn (Builder $customer): Builder => $customer->where('name', 'like', "%{$search}%")));
            })
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate($perPage);
    }

    public function paymentById(int $id): ?CustomerPayment
    {
        return CustomerPayment::query()->with(['customer:id,code,name', 'paymentMethod:id,code,name,type,requires_reference,requires_attachment', 'createdBy:id,name', 'validatedBy:id,name', 'allocations' => fn ($query) => $query->orderBy('id'), 'allocations.customerInvoice:id,reference,invoice_number,total_amount,currency,status', 'allocations.allocatedBy:id,name'])->withCount('allocations')->withSum('allocations', 'amount')->find($id);
    }

    public function lockPaymentById(int $id): ?CustomerPayment
    {
        return CustomerPayment::query()->lockForUpdate()->find($id);
    }

    public function activeCustomers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'currency']);
    }

    public function activePaymentMethods(): Collection
    {
        return PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'code', 'name', 'type', 'requires_reference', 'requires_attachment']);
    }

    public function paymentMethodById(int $id): ?PaymentMethod
    {
        return PaymentMethod::query()->where('is_active', true)->find($id);
    }

    public function validatedInvoicesForCustomer(int $customerId, string $currency): Collection
    {
        return CustomerInvoice::query()->where('customer_id', $customerId)->where('status', CustomerInvoiceStatus::Validated)->where('currency', $currency)
            ->withSum(['paymentAllocations as paid_amount' => fn (Builder $query): Builder => $query->whereHas('customerPayment', fn (Builder $payment): Builder => $payment->where('status', CustomerPaymentStatus::Validated))], 'amount')
            ->withSum(['creditNotes as credited_amount' => fn (Builder $query): Builder => $query->where('status', 'VALIDATED')], 'total_amount')
            ->orderBy('due_date')->orderBy('invoice_date')->get(['id', 'reference', 'invoice_number', 'customer_id', 'invoice_date', 'due_date', 'currency', 'total_amount']);
    }

    public function invoiceForAllocation(int $id, bool $lock = false): ?CustomerInvoice
    {
        $query = CustomerInvoice::query()->where('status', CustomerInvoiceStatus::Validated);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    public function validatedAllocatedAmount(int $invoiceId): float
    {
        return (float) CustomerPaymentAllocation::query()->where('customer_invoice_id', $invoiceId)->whereHas('customerPayment', fn (Builder $query): Builder => $query->where('status', CustomerPaymentStatus::Validated))->sum('amount');
    }

    public function customerExists(int $id): bool
    {
        return Customer::query()->where('is_active', true)->whereKey($id)->exists();
    }

    public function createPayment(array $attributes, array $allocations): CustomerPayment
    {
        return DB::transaction(function () use ($attributes, $allocations): CustomerPayment {
            $payment = CustomerPayment::query()->create($attributes);
            $payment->allocations()->createMany($allocations);

            return $this->paymentById((int) $payment->id) ?? throw (new ModelNotFoundException)->setModel(CustomerPayment::class, $payment->id);
        });
    }

    public function updatePayment(CustomerPayment $payment, array $attributes, array $allocations): CustomerPayment
    {
        foreach ($payment->allocations()->get() as $allocation) {
            $allocation->delete();
        } $payment->fill($attributes)->save();
        $payment->allocations()->createMany($allocations);

        return $this->paymentById((int) $payment->id) ?? throw (new ModelNotFoundException)->setModel(CustomerPayment::class, $payment->id);
    }

    public function savePayment(CustomerPayment $payment): CustomerPayment
    {
        $payment->save();

        return $this->paymentById((int) $payment->id) ?? throw (new ModelNotFoundException)->setModel(CustomerPayment::class, $payment->id);
    }
}
