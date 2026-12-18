<?php

namespace App\Services;

use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentStatus;
use App\Interfaces\SupplierPaymentManagementInterface;
use App\Models\PaymentMethod;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierPaymentManagementService
{
    public function __construct(private SupplierPaymentManagementInterface $supplierPaymentRepository) {}

    public function payments(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->supplierPaymentRepository->paginatePayments($filters, $perPage);
    }

    public function payment(string $encryptedId): SupplierPayment
    {
        $payment = $this->supplierPaymentRepository->paymentById($this->decryptId($encryptedId));

        return $payment ?? throw ValidationException::withMessages(['encrypted_id' => 'Le règlement sélectionné est introuvable.']);
    }

    public function options(?string $supplierEncryptedId, ?string $currency): array
    {
        $suppliers = $this->supplierPaymentRepository->activeSuppliers();
        $supplierTokens = $suppliers->mapWithKeys(fn ($supplier): array => [
            $supplier->id => Crypt::encryptString((string) $supplier->id),
        ]);
        $supplierId = $supplierEncryptedId ? $this->supplierId($supplierEncryptedId) : null;
        $invoices = collect();

        if ($supplierId !== null && $currency !== null) {
            if (! $this->supplierPaymentRepository->supplierExists($supplierId)) {
                throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est indisponible.']);
            }

            $invoices = $this->supplierPaymentRepository->validatedInvoicesForSupplier($supplierId, $currency)
                ->map(function (SupplierInvoice $invoice): array {
                    $paidAmount = (float) ($invoice->paid_amount ?? 0);
                    $creditedAmount = (float) ($invoice->credited_amount ?? 0);

                    return [
                        'encrypted_id' => Crypt::encryptString((string) $invoice->id),
                        'reference' => $invoice->reference,
                        'invoice_number' => $invoice->invoice_number,
                        'invoice_date' => $invoice->invoice_date?->toDateString(),
                        'due_date' => $invoice->due_date?->toDateString(),
                        'currency' => $invoice->currency,
                        'total_amount' => $invoice->total_amount,
                        'paid_amount' => number_format($paidAmount, 2, '.', ''),
                        'credited_amount' => number_format($creditedAmount, 2, '.', ''),
                        'remaining_amount' => number_format(max(0, (float) $invoice->total_amount - $paidAmount - $creditedAmount), 2, '.', ''),
                    ];
                })
                ->filter(fn (array $invoice): bool => (float) $invoice['remaining_amount'] > 0)
                ->values();
        }

        return [
            'suppliers' => $suppliers->map(fn ($supplier): array => [
                'encrypted_id' => $supplierTokens[$supplier->id],
                'code' => $supplier->code,
                'name' => $supplier->name,
                'currency' => $supplier->currency,
            ]),
            'payment_methods' => $this->supplierPaymentRepository->activePaymentMethods()
                ->map(fn ($method): array => [
                    'encrypted_id' => Crypt::encryptString((string) $method->id),
                    'code' => $method->code,
                    'name' => $method->name,
                    'type' => $method->type?->value,
                    'requires_reference' => $method->requires_reference,
                    'requires_attachment' => $method->requires_attachment,
                ]),
            'invoices' => $invoices,
        ];
    }

    public function supplierId(string $encryptedId): int
    {
        return $this->decryptId($encryptedId, 'supplier_encrypted_id');
    }

    public function create(array $data, User $actor): SupplierPayment
    {
        return DB::transaction(function () use ($data, $actor): SupplierPayment {
            [$supplierId, $paymentMethod] = $this->resolveReferences($data);
            $this->ensureReference($paymentMethod, $data);
            $allocations = $this->prepareAllocations(
                $data['allocations'],
                $supplierId,
                $data['currency'],
                (float) $data['amount'],
                (int) $actor->id,
            );

            return $this->supplierPaymentRepository->createPayment([
                'reference' => 'SPAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'supplier_id' => $supplierId,
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'currency' => $data['currency'],
                'payment_method_id' => $paymentMethod->id,
                'external_reference' => $data['external_reference'] ?? null,
                'payment_date' => $data['payment_date'],
                'status' => SupplierPaymentStatus::Draft,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ], $allocations);
        });
    }

    public function update(string $encryptedId, array $data, User $actor): SupplierPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment, $data, $actor): SupplierPayment {
            $lockedPayment = $this->supplierPaymentRepository->lockPaymentById((int) $payment->id);

            if ($lockedPayment === null || $lockedPayment->status !== SupplierPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement en brouillon peut être modifié.']);
            }

            [$supplierId, $paymentMethod] = $this->resolveReferences($data);
            $this->ensureReference($paymentMethod, $data);
            $allocations = $this->prepareAllocations(
                $data['allocations'],
                $supplierId,
                $data['currency'],
                (float) $data['amount'],
                (int) $actor->id,
            );

            return $this->supplierPaymentRepository->updatePayment($lockedPayment, [
                'supplier_id' => $supplierId,
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'currency' => $data['currency'],
                'payment_method_id' => $paymentMethod->id,
                'external_reference' => $data['external_reference'] ?? null,
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
            ], $allocations);
        });
    }

    public function validatePayment(string $encryptedId, User $actor): SupplierPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment, $actor): SupplierPayment {
            $lockedPayment = $this->supplierPaymentRepository->lockPaymentById((int) $payment->id);

            if ($lockedPayment === null || $lockedPayment->status !== SupplierPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement en brouillon peut être validé.']);
            }

            $lockedPayment->load('allocations');
            $allocatedCents = 0;

            foreach ($lockedPayment->allocations as $allocation) {
                $allocatedCents += $this->amountInCents((float) $allocation->amount);
                $this->assertInvoiceHasBalance(
                    (int) $allocation->supplier_invoice_id,
                    (int) $lockedPayment->supplier_id,
                    $lockedPayment->currency,
                    (float) $allocation->amount,
                    true,
                );
            }

            if ($lockedPayment->allocations->isEmpty()) {
                throw ValidationException::withMessages(['allocations' => 'Répartissez le règlement sur au moins une facture avant validation.']);
            }

            if ($allocatedCents > $this->amountInCents((float) $lockedPayment->amount)) {
                throw ValidationException::withMessages(['allocations' => 'Le total réparti dépasse le montant du règlement.']);
            }

            $lockedPayment->status = SupplierPaymentStatus::Validated;
            $lockedPayment->validated_by = $actor->id;
            $lockedPayment->validated_at = now();

            return $this->supplierPaymentRepository->savePayment($lockedPayment);
        });
    }

    public function cancel(string $encryptedId): SupplierPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment): SupplierPayment {
            $lockedPayment = $this->supplierPaymentRepository->lockPaymentById((int) $payment->id);

            if ($lockedPayment === null || $lockedPayment->status !== SupplierPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement en brouillon peut être annulé.']);
            }

            $lockedPayment->status = SupplierPaymentStatus::Cancelled;

            return $this->supplierPaymentRepository->savePayment($lockedPayment);
        });
    }

    private function resolveReferences(array $data): array
    {
        $supplierId = $this->decryptId($data['supplier_encrypted_id'], 'supplier_encrypted_id');
        $paymentMethodId = $this->decryptId($data['payment_method_encrypted_id'], 'payment_method_encrypted_id');
        $paymentMethod = $this->supplierPaymentRepository->paymentMethodById($paymentMethodId);

        if (! $this->supplierPaymentRepository->supplierExists($supplierId)) {
            throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est indisponible.']);
        }

        if ($paymentMethod === null) {
            throw ValidationException::withMessages(['payment_method_encrypted_id' => 'Le mode de règlement sélectionné est indisponible.']);
        }

        return [$supplierId, $paymentMethod];
    }

    private function ensureReference(PaymentMethod $paymentMethod, array $data): void
    {
        if ($paymentMethod->requires_reference && empty($data['external_reference'])) {
            throw ValidationException::withMessages(['external_reference' => 'Ce mode de règlement exige une référence externe.']);
        }
    }

    /** @return list<array<string, mixed>> */
    private function prepareAllocations(array $allocations, int $supplierId, string $currency, float $paymentAmount, int $actorId): array
    {
        $rows = [];
        $allocatedCents = 0;
        $invoiceIds = [];

        foreach ($allocations as $index => $allocation) {
            $invoiceId = $this->decryptId($allocation['supplier_invoice_encrypted_id'], "allocations.{$index}.supplier_invoice_encrypted_id");

            if (in_array($invoiceId, $invoiceIds, true)) {
                throw ValidationException::withMessages(["allocations.{$index}.supplier_invoice_encrypted_id" => 'Une facture ne peut apparaître qu’une fois dans la répartition.']);
            }

            $invoiceIds[] = $invoiceId;
            $amount = (float) $allocation['amount'];
            $allocatedCents += $this->amountInCents($amount);
            $this->assertInvoiceHasBalance($invoiceId, $supplierId, $currency, $amount, true);
            $rows[] = [
                'supplier_invoice_id' => $invoiceId,
                'amount' => number_format($amount, 2, '.', ''),
                'allocated_at' => now(),
                'allocated_by' => $actorId,
            ];
        }

        if ($allocatedCents > $this->amountInCents($paymentAmount)) {
            throw ValidationException::withMessages(['allocations' => 'Le total réparti dépasse le montant du règlement.']);
        }

        return $rows;
    }

    private function assertInvoiceHasBalance(int $invoiceId, int $supplierId, string $currency, float $allocationAmount, bool $lock): void
    {
        $invoice = $this->supplierPaymentRepository->invoiceForAllocation($invoiceId, $lock);

        if ($invoice === null || (int) $invoice->supplier_id !== $supplierId || $invoice->currency !== $currency || $invoice->status !== SupplierInvoiceStatus::Validated) {
            throw ValidationException::withMessages(['allocations' => 'Une facture sélectionnée ne correspond pas à ce fournisseur, cette devise ou n’est pas validée.']);
        }

        $paidAmount = $this->supplierPaymentRepository->validatedAllocatedAmount($invoiceId);
        $creditedAmount = $this->supplierPaymentRepository->validatedCreditedAmount($invoiceId);
        $remainingCents = $this->amountInCents((float) $invoice->total_amount)
            - $this->amountInCents($paidAmount)
            - $this->amountInCents($creditedAmount);

        if ($this->amountInCents($allocationAmount) > $remainingCents) {
            throw ValidationException::withMessages(['allocations' => "Le montant réparti dépasse le solde dû de la facture {$invoice->invoice_number}."]);
        }
    }

    private function amountInCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            return (int) Crypt::decryptString($encryptedId);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant fourni est invalide.']);
        }
    }
}
