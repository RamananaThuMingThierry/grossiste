<?php

namespace App\Repositories;

use App\Enums\SupplierCreditNoteStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentStatus;
use App\Enums\SupplierReturnStatus;
use App\Interfaces\SupplierCreditNoteManagementInterface;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\SupplierPaymentAllocation;
use App\Models\SupplierReturn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SupplierCreditNoteManagementRepository implements SupplierCreditNoteManagementInterface
{
    public function paginateCreditNotes(array $filters, int $perPage): LengthAwarePaginator
    {
        return SupplierCreditNote::query()
            ->with(['supplier:id,code,name', 'supplierInvoice:id,invoice_number,reference', 'supplierReturn:id,reference', 'createdBy:id,name', 'validatedBy:id,name'])
            ->withCount('items')
            ->withSum('items', 'total_amount')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('credit_note_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('supplierInvoice', fn (Builder $invoice): Builder => $invoice->where('invoice_number', 'like', "%{$search}%"))
                        ->orWhereHas('supplierReturn', fn (Builder $supplierReturn): Builder => $supplierReturn->where('reference', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('credit_note_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function creditNoteById(int $id): ?SupplierCreditNote
    {
        return SupplierCreditNote::query()
            ->with([
                'supplier:id,code,name,currency',
                'supplierInvoice:id,supplier_id,invoice_number,reference,currency,total_amount',
                'supplierReturn:id,supplier_id,reference',
                'createdBy:id,name',
                'validatedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.supplierInvoiceItem',
                'items.supplierInvoiceItem.product',
            ])
            ->withCount('items')
            ->withSum('items', 'total_amount')
            ->find($id);
    }

    public function lockCreditNoteById(int $id): ?SupplierCreditNote
    {
        return SupplierCreditNote::query()->lockForUpdate()->find($id);
    }

    public function validatedInvoices(): Collection
    {
        return SupplierInvoice::query()
            ->where('status', SupplierInvoiceStatus::Validated)
            ->with([
                'supplier:id,code,name,currency',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product',
            ])
            ->withSum([
                'paymentAllocations as paid_amount' => fn (Builder $query): Builder => $query->whereHas(
                    'supplierPayment',
                    fn (Builder $payment): Builder => $payment->where('status', SupplierPaymentStatus::Validated),
                ),
            ], 'amount')
            ->withSum([
                'supplierCreditNotes as credited_amount' => fn (Builder $query): Builder => $query->where('status', SupplierCreditNoteStatus::Validated),
            ], 'total_amount')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();
    }

    public function verifiedReturns(): Collection
    {
        return SupplierReturn::query()
            ->where('status', SupplierReturnStatus::Verified)
            ->with(['supplier:id,code,name,currency', 'goodsReceipt:id,purchase_order_id,reference', 'goodsReceipt.purchaseOrder:id,currency'])
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->get();
    }

    public function invoiceForCredit(int $id, bool $lock = false): ?SupplierInvoice
    {
        $query = SupplierInvoice::query()->where('status', SupplierInvoiceStatus::Validated);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    public function returnForCredit(int $id, bool $lock = false): ?SupplierReturn
    {
        $query = SupplierReturn::query()->where('status', SupplierReturnStatus::Verified);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    public function invoiceItemForCredit(int $invoiceId, int $itemId): ?SupplierInvoiceItem
    {
        return SupplierInvoiceItem::query()->where('supplier_invoice_id', $invoiceId)->find($itemId);
    }

    public function creditNoteNumberExists(int $supplierId, string $number, ?int $ignoreId = null): bool
    {
        return SupplierCreditNote::query()
            ->where('supplier_id', $supplierId)
            ->where('credit_note_number', $number)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function validatedCreditedAmount(int $invoiceId, ?int $excludeCreditNoteId = null): float
    {
        return (float) SupplierCreditNote::query()
            ->where('supplier_invoice_id', $invoiceId)
            ->where('status', SupplierCreditNoteStatus::Validated)
            ->when($excludeCreditNoteId !== null, fn (Builder $query): Builder => $query->whereKeyNot($excludeCreditNoteId))
            ->sum('total_amount');
    }

    public function validatedPaidAmount(int $invoiceId): float
    {
        return (float) SupplierPaymentAllocation::query()
            ->where('supplier_invoice_id', $invoiceId)
            ->whereHas('supplierPayment', fn (Builder $payment): Builder => $payment->where('status', SupplierPaymentStatus::Validated))
            ->sum('amount');
    }

    public function createCreditNote(array $attributes, array $items): SupplierCreditNote
    {
        return DB::transaction(function () use ($attributes, $items): SupplierCreditNote {
            $creditNote = SupplierCreditNote::query()->create($attributes);
            $creditNote->items()->createMany($items);

            return $this->creditNoteById((int) $creditNote->id)
                ?? throw (new ModelNotFoundException)->setModel(SupplierCreditNote::class, $creditNote->id);
        });
    }

    public function updateCreditNote(SupplierCreditNote $creditNote, array $attributes, array $items): SupplierCreditNote
    {
        foreach ($creditNote->items()->get() as $item) {
            $item->delete();
        }

        $creditNote->fill($attributes)->save();
        $creditNote->items()->createMany($items);

        return $this->creditNoteById((int) $creditNote->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierCreditNote::class, $creditNote->id);
    }

    public function saveCreditNote(SupplierCreditNote $creditNote): SupplierCreditNote
    {
        $creditNote->save();

        return $this->creditNoteById((int) $creditNote->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierCreditNote::class, $creditNote->id);
    }
}
