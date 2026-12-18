<?php

namespace App\Interfaces;

use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\SupplierReturn;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SupplierCreditNoteManagementInterface
{
    public function paginateCreditNotes(array $filters, int $perPage): LengthAwarePaginator;

    public function creditNoteById(int $id): ?SupplierCreditNote;

    public function lockCreditNoteById(int $id): ?SupplierCreditNote;

    public function validatedInvoices(): Collection;

    public function verifiedReturns(): Collection;

    public function invoiceForCredit(int $id, bool $lock = false): ?SupplierInvoice;

    public function returnForCredit(int $id, bool $lock = false): ?SupplierReturn;

    public function invoiceItemForCredit(int $invoiceId, int $itemId): ?SupplierInvoiceItem;

    public function creditNoteNumberExists(int $supplierId, string $number, ?int $ignoreId = null): bool;

    public function validatedCreditedAmount(int $invoiceId, ?int $excludeCreditNoteId = null): float;

    public function validatedPaidAmount(int $invoiceId): float;

    public function createCreditNote(array $attributes, array $items): SupplierCreditNote;

    public function updateCreditNote(SupplierCreditNote $creditNote, array $attributes, array $items): SupplierCreditNote;

    public function saveCreditNote(SupplierCreditNote $creditNote): SupplierCreditNote;
}
