<?php

namespace App\Repositories;

use App\Enums\SupplierCreditNoteStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentStatus;
use App\Interfaces\SupplierPaymentManagementInterface;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SupplierPaymentManagementRepository implements SupplierPaymentManagementInterface
{
    public function paginatePayments(array $filters, int $perPage): LengthAwarePaginator
    {
        return SupplierPayment::query()
            ->with(['supplier:id,code,name', 'paymentMethod:id,code,name,type', 'createdBy:id,name', 'validatedBy:id,name'])
            ->withCount('allocations')
            ->withSum('allocations', 'amount')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['supplier_id'] ?? null, fn (Builder $query, int $supplierId): Builder => $query->where('supplier_id', $supplierId))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('external_reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function paymentById(int $id): ?SupplierPayment
    {
        return SupplierPayment::query()
            ->with([
                'supplier:id,code,name',
                'paymentMethod:id,code,name,type,requires_reference,requires_attachment',
                'createdBy:id,name',
                'validatedBy:id,name',
                'allocations' => fn ($query) => $query->orderBy('id'),
                'allocations.supplierInvoice:id,reference,invoice_number,total_amount,currency,status',
                'allocations.allocatedBy:id,name',
            ])
            ->withCount('allocations')
            ->find($id);
    }

    public function lockPaymentById(int $id): ?SupplierPayment
    {
        return SupplierPayment::query()->lockForUpdate()->find($id);
    }

    public function activeSuppliers(): Collection
    {
        return Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'currency']);
    }

    public function activePaymentMethods(): Collection
    {
        return PaymentMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'requires_reference', 'requires_attachment']);
    }

    public function paymentMethodById(int $id): ?PaymentMethod
    {
        return PaymentMethod::query()->where('is_active', true)->find($id);
    }

    public function validatedInvoicesForSupplier(int $supplierId, string $currency): Collection
    {
        return SupplierInvoice::query()
            ->where('supplier_id', $supplierId)
            ->where('status', SupplierInvoiceStatus::Validated)
            ->where('currency', $currency)
            ->withSum([
                'paymentAllocations as paid_amount' => fn (Builder $query): Builder => $query->whereHas(
                    'supplierPayment',
                    fn (Builder $payment): Builder => $payment->where('status', SupplierPaymentStatus::Validated),
                ),
            ], 'amount')
            ->withSum([
                'supplierCreditNotes as credited_amount' => fn (Builder $query): Builder => $query->where('status', SupplierCreditNoteStatus::Validated),
            ], 'total_amount')
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->get(['id', 'reference', 'invoice_number', 'supplier_id', 'invoice_date', 'due_date', 'currency', 'total_amount']);
    }

    public function invoiceForAllocation(int $id, bool $lock = false): ?SupplierInvoice
    {
        $query = SupplierInvoice::query()->where('status', SupplierInvoiceStatus::Validated);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    public function validatedAllocatedAmount(int $invoiceId, ?int $excludePaymentId = null): float
    {
        return (float) SupplierPaymentAllocation::query()
            ->where('supplier_invoice_id', $invoiceId)
            ->whereHas('supplierPayment', function (Builder $query) use ($excludePaymentId): void {
                $query->where('status', SupplierPaymentStatus::Validated)
                    ->when($excludePaymentId !== null, fn (Builder $payment): Builder => $payment->where('id', '!=', $excludePaymentId));
            })
            ->sum('amount');
    }

    public function validatedCreditedAmount(int $invoiceId): float
    {
        return (float) SupplierCreditNote::query()
            ->where('supplier_invoice_id', $invoiceId)
            ->where('status', SupplierCreditNoteStatus::Validated)
            ->sum('total_amount');
    }

    public function supplierExists(int $id): bool
    {
        return Supplier::query()->where('is_active', true)->whereKey($id)->exists();
    }

    public function createPayment(array $attributes, array $allocations): SupplierPayment
    {
        return DB::transaction(function () use ($attributes, $allocations): SupplierPayment {
            $payment = SupplierPayment::query()->create($attributes);
            $payment->allocations()->createMany($allocations);

            return $this->paymentById((int) $payment->id)
                ?? throw (new ModelNotFoundException)->setModel(SupplierPayment::class, $payment->id);
        });
    }

    public function updatePayment(SupplierPayment $payment, array $attributes, array $allocations): SupplierPayment
    {
        foreach ($payment->allocations()->get() as $allocation) {
            $allocation->delete();
        }

        $payment->fill($attributes)->save();
        $payment->allocations()->createMany($allocations);

        return $this->paymentById((int) $payment->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierPayment::class, $payment->id);
    }

    public function savePayment(SupplierPayment $payment): SupplierPayment
    {
        $payment->save();

        return $this->paymentById((int) $payment->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierPayment::class, $payment->id);
    }
}
