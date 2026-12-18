<?php

namespace App\Services;

use App\Enums\SupplierCreditNoteStatus;
use App\Interfaces\SupplierCreditNoteManagementInterface;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierCreditNoteManagementService
{
    public function __construct(private SupplierCreditNoteManagementInterface $creditNoteRepository) {}

    public function creditNotes(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->creditNoteRepository->paginateCreditNotes($filters, $perPage);
    }

    public function creditNote(string $encryptedId): SupplierCreditNote
    {
        $creditNote = $this->creditNoteRepository->creditNoteById($this->decryptId($encryptedId));

        return $creditNote ?? throw ValidationException::withMessages(['encrypted_id' => 'L’avoir sélectionné est introuvable.']);
    }

    public function options(): array
    {
        $supplierTokens = [];
        $supplierToken = function (int $supplierId) use (&$supplierTokens): string {
            return $supplierTokens[$supplierId] ??= Crypt::encryptString((string) $supplierId);
        };

        $invoices = $this->creditNoteRepository->validatedInvoices()->map(function (SupplierInvoice $invoice) use ($supplierToken): array {
            $paidAmount = (float) ($invoice->paid_amount ?? 0);
            $creditedAmount = (float) ($invoice->credited_amount ?? 0);
            $remainingAmount = max(0, (float) $invoice->total_amount - $paidAmount - $creditedAmount);

            return [
                'encrypted_id' => Crypt::encryptString((string) $invoice->id),
                'invoice_number' => $invoice->invoice_number,
                'reference' => $invoice->reference,
                'supplier_encrypted_id' => $supplierToken((int) $invoice->supplier_id),
                'supplier' => $invoice->supplier?->name,
                'supplier_code' => $invoice->supplier?->code,
                'supplier_currency' => $invoice->supplier?->currency,
                'currency' => $invoice->currency,
                'total_amount' => $invoice->total_amount,
                'remaining_amount' => number_format($remainingAmount, 2, '.', ''),
                'items' => $invoice->items->map(fn ($item): array => [
                    'encrypted_id' => Crypt::encryptString((string) $item->id),
                    'description' => $item->product?->name ?? $item->description,
                    'accounting_reference' => $item->accounting_reference,
                    'total_amount' => $item->total_amount,
                ])->values(),
            ];
        })->values();

        $returns = $this->creditNoteRepository->verifiedReturns()->map(fn (SupplierReturn $supplierReturn): array => [
            'encrypted_id' => Crypt::encryptString((string) $supplierReturn->id),
            'reference' => $supplierReturn->reference,
            'supplier_encrypted_id' => $supplierToken((int) $supplierReturn->supplier_id),
            'supplier' => $supplierReturn->supplier?->name,
            'supplier_code' => $supplierReturn->supplier?->code,
            'currency' => $supplierReturn->goodsReceipt?->purchaseOrder?->currency ?? $supplierReturn->supplier?->currency,
            'supplier_currency' => $supplierReturn->supplier?->currency,
            'goods_receipt_reference' => $supplierReturn->goodsReceipt?->reference,
        ])->values();

        $suppliers = $invoices->concat($returns)
            ->unique('supplier_encrypted_id')
            ->map(fn (array $record): array => [
                'encrypted_id' => $record['supplier_encrypted_id'],
                'name' => $record['supplier'],
                'code' => $record['supplier_code'] ?? null,
                'currency' => $record['supplier_currency'] ?? $record['currency'] ?? 'MGA',
            ])
            ->values();

        return ['suppliers' => $suppliers, 'invoices' => $invoices, 'returns' => $returns];
    }

    public function create(array $data, User $actor): SupplierCreditNote
    {
        [$supplierId, $invoice, $supplierReturn, $currency] = $this->resolveReferences($data);
        $this->ensureCreditNoteNumberAvailable($supplierId, $data['credit_note_number']);
        [$items, $subtotal, $taxAmount, $totalAmount] = $this->prepareItems($data['items'], $invoice);

        return $this->creditNoteRepository->createCreditNote([
            'reference' => 'SCN-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'supplier_id' => $supplierId,
            'supplier_invoice_id' => $invoice?->id,
            'supplier_return_id' => $supplierReturn?->id,
            'credit_note_number' => $data['credit_note_number'],
            'credit_note_date' => $data['credit_note_date'],
            'currency' => $currency,
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'tax_amount' => number_format($taxAmount, 2, '.', ''),
            'total_amount' => number_format($totalAmount, 2, '.', ''),
            'status' => SupplierCreditNoteStatus::Draft,
            'reason' => $data['reason'],
            'created_by' => $actor->id,
        ], $items);
    }

    public function update(string $encryptedId, array $data): SupplierCreditNote
    {
        $creditNote = $this->creditNote($encryptedId);

        return DB::transaction(function () use ($creditNote, $data): SupplierCreditNote {
            $lockedCreditNote = $this->creditNoteRepository->lockCreditNoteById((int) $creditNote->id);

            if ($lockedCreditNote === null || $lockedCreditNote->status !== SupplierCreditNoteStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un avoir en brouillon peut être modifié.']);
            }

            [$supplierId, $invoice, $supplierReturn, $currency] = $this->resolveReferences($data, true);
            $this->ensureCreditNoteNumberAvailable($supplierId, $data['credit_note_number'], (int) $lockedCreditNote->id);
            [$items, $subtotal, $taxAmount, $totalAmount] = $this->prepareItems($data['items'], $invoice);

            return $this->creditNoteRepository->updateCreditNote($lockedCreditNote, [
                'supplier_id' => $supplierId,
                'supplier_invoice_id' => $invoice?->id,
                'supplier_return_id' => $supplierReturn?->id,
                'credit_note_number' => $data['credit_note_number'],
                'credit_note_date' => $data['credit_note_date'],
                'currency' => $currency,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'tax_amount' => number_format($taxAmount, 2, '.', ''),
                'total_amount' => number_format($totalAmount, 2, '.', ''),
                'reason' => $data['reason'],
            ], $items);
        });
    }

    public function validateCreditNote(string $encryptedId, User $actor): SupplierCreditNote
    {
        $creditNote = $this->creditNote($encryptedId);

        return DB::transaction(function () use ($creditNote, $actor): SupplierCreditNote {
            $lockedCreditNote = $this->creditNoteRepository->lockCreditNoteById((int) $creditNote->id);

            if ($lockedCreditNote === null || $lockedCreditNote->status !== SupplierCreditNoteStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un avoir en brouillon peut être validé.']);
            }

            $lockedCreditNote->load('items');

            if ($lockedCreditNote->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Ajoutez au moins une ligne avant de valider l’avoir.']);
            }

            if ($lockedCreditNote->supplier_invoice_id !== null) {
                $invoice = $this->creditNoteRepository->invoiceForCredit((int) $lockedCreditNote->supplier_invoice_id, true);

                if ($invoice === null || (int) $invoice->supplier_id !== (int) $lockedCreditNote->supplier_id || $invoice->currency !== $lockedCreditNote->currency) {
                    throw ValidationException::withMessages(['supplier_invoice_encrypted_id' => 'La facture liée n’est plus valide pour ce fournisseur ou cette devise.']);
                }

                $paidAmount = $this->creditNoteRepository->validatedPaidAmount((int) $invoice->id);
                $previousCredits = $this->creditNoteRepository->validatedCreditedAmount((int) $invoice->id, (int) $lockedCreditNote->id);
                $availableAmount = (float) $invoice->total_amount - $paidAmount - $previousCredits;

                if ((float) $lockedCreditNote->total_amount > $availableAmount + 0.00001) {
                    throw ValidationException::withMessages(['total_amount' => 'Le montant de l’avoir dépasse le solde restant dû sur la facture.']);
                }
            }

            $lockedCreditNote->status = SupplierCreditNoteStatus::Validated;
            $lockedCreditNote->validated_by = $actor->id;
            $lockedCreditNote->validated_at = now();

            return $this->creditNoteRepository->saveCreditNote($lockedCreditNote);
        });
    }

    public function cancel(string $encryptedId): SupplierCreditNote
    {
        $creditNote = $this->creditNote($encryptedId);

        return DB::transaction(function () use ($creditNote): SupplierCreditNote {
            $lockedCreditNote = $this->creditNoteRepository->lockCreditNoteById((int) $creditNote->id);

            if ($lockedCreditNote === null || $lockedCreditNote->status !== SupplierCreditNoteStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un avoir en brouillon peut être annulé.']);
            }

            $lockedCreditNote->status = SupplierCreditNoteStatus::Cancelled;

            return $this->creditNoteRepository->saveCreditNote($lockedCreditNote);
        });
    }

    /** @return array{int, SupplierInvoice|null, SupplierReturn|null, string} */
    private function resolveReferences(array $data, bool $lock = false): array
    {
        $supplierId = $this->decryptId($data['supplier_encrypted_id'], 'supplier_encrypted_id');
        $invoice = ! empty($data['supplier_invoice_encrypted_id'])
            ? $this->creditNoteRepository->invoiceForCredit($this->decryptId($data['supplier_invoice_encrypted_id'], 'supplier_invoice_encrypted_id'), $lock)
            : null;
        $supplierReturn = ! empty($data['supplier_return_encrypted_id'])
            ? $this->creditNoteRepository->returnForCredit($this->decryptId($data['supplier_return_encrypted_id'], 'supplier_return_encrypted_id'), $lock)
            : null;

        if ($invoice === null && $supplierReturn === null) {
            throw ValidationException::withMessages(['supplier_invoice_encrypted_id' => 'Liez l’avoir à une facture ou à un retour fournisseur vérifié.']);
        }

        if (($invoice !== null && (int) $invoice->supplier_id !== $supplierId)
            || ($supplierReturn !== null && (int) $supplierReturn->supplier_id !== $supplierId)) {
            throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le document lié ne correspond pas au fournisseur sélectionné.']);
        }

        $currency = $invoice?->currency ?? strtoupper($data['currency']);

        if ($invoice !== null && isset($data['currency']) && strtoupper($data['currency']) !== $invoice->currency) {
            throw ValidationException::withMessages(['currency' => 'La devise doit correspondre à celle de la facture liée.']);
        }

        if ($supplierReturn !== null && $invoice !== null) {
            $return = $this->creditNoteRepository->returnForCredit((int) $supplierReturn->id);
            $receiptPurchaseOrderId = $return?->goodsReceipt?->purchase_order_id;
            $returnCurrency = $return?->goodsReceipt?->purchaseOrder?->currency;

            if ($receiptPurchaseOrderId !== null && (int) $invoice->purchase_order_id !== (int) $receiptPurchaseOrderId) {
                throw ValidationException::withMessages(['supplier_return_encrypted_id' => 'Le retour et la facture ne correspondent pas au même bon de commande.']);
            }

            if ($returnCurrency !== null && $returnCurrency !== $currency) {
                throw ValidationException::withMessages(['currency' => 'La devise de l’avoir doit correspondre à celle du retour lié.']);
            }
        } elseif ($supplierReturn !== null) {
            $return = $this->creditNoteRepository->returnForCredit((int) $supplierReturn->id);
            $returnCurrency = $return?->goodsReceipt?->purchaseOrder?->currency;

            if ($returnCurrency !== null && $returnCurrency !== $currency) {
                throw ValidationException::withMessages(['currency' => 'La devise de l’avoir doit correspondre à celle du retour lié.']);
            }
        }

        return [$supplierId, $invoice, $supplierReturn, $currency];
    }

    /** @param list<array<string, mixed>> $items @return array{list<array<string, mixed>>, float, float, float} */
    private function prepareItems(array $items, ?SupplierInvoice $invoice): array
    {
        $prepared = [];
        $subtotalTotal = 0.0;
        $taxTotal = 0.0;
        $total = 0.0;

        foreach ($items as $index => $item) {
            $invoiceItemId = null;

            if (! empty($item['supplier_invoice_item_encrypted_id'])) {
                if ($invoice === null) {
                    throw ValidationException::withMessages(["items.{$index}.supplier_invoice_item_encrypted_id" => 'La ligne facture exige une facture liée à l’avoir.']);
                }

                $invoiceItemId = $this->decryptId($item['supplier_invoice_item_encrypted_id'], "items.{$index}.supplier_invoice_item_encrypted_id");

                if ($this->creditNoteRepository->invoiceItemForCredit((int) $invoice->id, $invoiceItemId) === null) {
                    throw ValidationException::withMessages(["items.{$index}.supplier_invoice_item_encrypted_id" => 'La ligne sélectionnée ne correspond pas à la facture liée.']);
                }
            }

            $subtotal = round((float) $item['subtotal'], 2);
            $taxAmount = round((float) ($item['tax_amount'] ?? 0), 2);
            $lineTotal = $subtotal + $taxAmount;

            if ($subtotal <= 0 || $lineTotal <= 0) {
                throw ValidationException::withMessages(["items.{$index}.subtotal" => 'Le montant de la ligne doit être supérieur à zéro.']);
            }

            $subtotalTotal += $subtotal;
            $taxTotal += $taxAmount;
            $total += $lineTotal;
            $prepared[] = [
                'supplier_invoice_item_id' => $invoiceItemId,
                'description' => $item['description'],
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'tax_amount' => number_format($taxAmount, 2, '.', ''),
                'total_amount' => number_format($lineTotal, 2, '.', ''),
                'reason' => $item['reason'] ?? null,
            ];
        }

        return [$prepared, $subtotalTotal, $taxTotal, $total];
    }

    private function ensureCreditNoteNumberAvailable(int $supplierId, string $number, ?int $ignoreId = null): void
    {
        if ($this->creditNoteRepository->creditNoteNumberExists($supplierId, $number, $ignoreId)) {
            throw ValidationException::withMessages(['credit_note_number' => 'Ce numéro d’avoir existe déjà pour ce fournisseur.']);
        }
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
