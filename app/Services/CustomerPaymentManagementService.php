<?php

namespace App\Services;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\CustomerPaymentStatus;
use App\Interfaces\CustomerPaymentManagementInterface;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPaymentManagementService
{
    public function __construct(private CustomerPaymentManagementInterface $repository) {}

    public function payments(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginatePayments($filters, $perPage);
    }

    public function payment(string $encryptedId): CustomerPayment
    {
        return $this->repository->paymentById($this->decryptId($encryptedId)) ?? throw ValidationException::withMessages(['encrypted_id' => 'Le règlement est introuvable.']);
    }

    public function customerId(string $encryptedId): int
    {
        return $this->decryptId($encryptedId, 'customer_encrypted_id');
    }

    public function options(?string $customerEncryptedId, ?string $currency): array
    {
        $customers = $this->repository->activeCustomers();
        $customerTokens = $customers->mapWithKeys(fn ($customer): array => [$customer->id => Crypt::encryptString((string) $customer->id)]);
        $customerId = $customerEncryptedId ? $this->customerId($customerEncryptedId) : null;
        $invoices = collect();

        if ($customerId !== null && $currency !== null) {
            if (! $this->repository->customerExists($customerId)) {
                throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est indisponible.']);
            }
            $invoices = $this->repository->validatedInvoicesForCustomer($customerId, $currency)->map(function (CustomerInvoice $invoice): array {
                $paid = (float) ($invoice->paid_amount ?? 0);
                $credited = (float) ($invoice->credited_amount ?? 0);

                return ['encrypted_id' => Crypt::encryptString((string) $invoice->id), 'reference' => $invoice->reference, 'invoice_number' => $invoice->invoice_number, 'invoice_date' => $invoice->invoice_date?->toDateString(), 'due_date' => $invoice->due_date?->toDateString(), 'currency' => $invoice->currency, 'total_amount' => $invoice->total_amount, 'paid_amount' => number_format($paid, 2, '.', ''), 'credited_amount' => number_format($credited, 2, '.', ''), 'remaining_amount' => number_format(max(0, (float) $invoice->total_amount - $paid - $credited), 2, '.', '')];
            })->filter(fn (array $invoice): bool => (float) $invoice['remaining_amount'] > 0)->values();
        }

        return [
            'customers' => $customers->map(fn ($customer): array => ['encrypted_id' => $customerTokens[$customer->id], 'code' => $customer->code, 'name' => $customer->name, 'currency' => $customer->currency]),
            'payment_methods' => $this->repository->activePaymentMethods()->map(fn ($method): array => ['encrypted_id' => Crypt::encryptString((string) $method->id), 'code' => $method->code, 'name' => $method->name, 'type' => $method->type?->value, 'requires_reference' => $method->requires_reference, 'requires_attachment' => $method->requires_attachment]),
            'invoices' => $invoices,
        ];
    }

    public function create(array $data, User $actor): CustomerPayment
    {
        return DB::transaction(function () use ($data, $actor): CustomerPayment {
            [$customerId, $paymentMethod] = $this->resolveReferences($data);
            $this->ensureReference($paymentMethod, $data);
            $allocations = $this->prepareAllocations($data['allocations'], $customerId, $data['currency'], (float) $data['amount'], (int) $actor->id);

            return $this->repository->createPayment(['reference' => 'CPAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)), 'customer_id' => $customerId, 'amount' => number_format((float) $data['amount'], 2, '.', ''), 'currency' => $data['currency'], 'payment_method_id' => $paymentMethod->id, 'external_reference' => $data['external_reference'] ?? null, 'payment_date' => $data['payment_date'], 'status' => CustomerPaymentStatus::Draft, 'notes' => $data['notes'] ?? null, 'created_by' => $actor->id], $allocations);
        });
    }

    public function update(string $encryptedId, array $data, User $actor): CustomerPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment, $data, $actor): CustomerPayment {
            $locked = $this->repository->lockPaymentById((int) $payment->id);
            if ($locked === null || $locked->status !== CustomerPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement brouillon peut être modifié.']);
            }
            [$customerId, $paymentMethod] = $this->resolveReferences($data);
            $this->ensureReference($paymentMethod, $data);
            $allocations = $this->prepareAllocations($data['allocations'], $customerId, $data['currency'], (float) $data['amount'], (int) $actor->id);

            return $this->repository->updatePayment($locked, ['customer_id' => $customerId, 'amount' => number_format((float) $data['amount'], 2, '.', ''), 'currency' => $data['currency'], 'payment_method_id' => $paymentMethod->id, 'external_reference' => $data['external_reference'] ?? null, 'payment_date' => $data['payment_date'], 'notes' => $data['notes'] ?? null], $allocations);
        });
    }

    public function validatePayment(string $encryptedId, User $actor): CustomerPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment, $actor): CustomerPayment {
            $locked = $this->repository->lockPaymentById((int) $payment->id);
            if ($locked === null || $locked->status !== CustomerPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement brouillon peut être validé.']);
            }
            $locked->load('allocations');
            $allocatedCents = 0;
            foreach ($locked->allocations as $allocation) {
                $allocatedCents += $this->amountInCents((float) $allocation->amount);
                $this->assertInvoiceBalance((int) $allocation->customer_invoice_id, (int) $locked->customer_id, $locked->currency, (float) $allocation->amount, true);
            }
            if ($locked->allocations->isEmpty()) {
                throw ValidationException::withMessages(['allocations' => 'Répartissez le règlement sur au moins une facture avant validation.']);
            }
            if ($allocatedCents > $this->amountInCents((float) $locked->amount)) {
                throw ValidationException::withMessages(['allocations' => 'Le total réparti dépasse le montant du règlement.']);
            }
            $locked->status = CustomerPaymentStatus::Validated;
            $locked->validated_by = $actor->id;
            $locked->validated_at = now();

            return $this->repository->savePayment($locked);
        });
    }

    public function cancel(string $encryptedId): CustomerPayment
    {
        $payment = $this->payment($encryptedId);

        return DB::transaction(function () use ($payment): CustomerPayment {
            $locked = $this->repository->lockPaymentById((int) $payment->id);
            if ($locked === null || $locked->status !== CustomerPaymentStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un règlement brouillon peut être annulé.']);
            }
            $locked->status = CustomerPaymentStatus::Cancelled;

            return $this->repository->savePayment($locked);
        });
    }

    /** @return array{int, PaymentMethod} */
    private function resolveReferences(array $data): array
    {
        $customerId = $this->customerId($data['customer_encrypted_id']);
        $methodId = $this->decryptId($data['payment_method_encrypted_id'], 'payment_method_encrypted_id');
        $method = $this->repository->paymentMethodById($methodId);
        if (! $this->repository->customerExists($customerId)) {
            throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est indisponible.']);
        }
        if ($method === null) {
            throw ValidationException::withMessages(['payment_method_encrypted_id' => 'Le mode de règlement sélectionné est indisponible.']);
        }

        return [$customerId, $method];
    }

    private function ensureReference(PaymentMethod $method, array $data): void
    {
        if ($method->requires_reference && empty($data['external_reference'])) {
            throw ValidationException::withMessages(['external_reference' => 'Ce mode de règlement exige une référence externe.']);
        }
    }

    /** @return list<array<string, mixed>> */
    private function prepareAllocations(array $allocations, int $customerId, string $currency, float $paymentAmount, int $actorId): array
    {
        $rows = [];
        $cents = 0;
        $invoiceIds = [];
        foreach ($allocations as $index => $allocation) {
            $invoiceId = $this->decryptId($allocation['customer_invoice_encrypted_id'], "allocations.{$index}.customer_invoice_encrypted_id");
            if (in_array($invoiceId, $invoiceIds, true)) {
                throw ValidationException::withMessages(["allocations.{$index}.customer_invoice_encrypted_id" => 'Une facture ne peut apparaître qu’une fois dans la répartition.']);
            }
            $invoiceIds[] = $invoiceId;
            $amount = (float) $allocation['amount'];
            $cents += $this->amountInCents($amount);
            $this->assertInvoiceBalance($invoiceId, $customerId, $currency, $amount, true);
            $rows[] = ['customer_invoice_id' => $invoiceId, 'amount' => number_format($amount, 2, '.', ''), 'allocated_at' => now(), 'allocated_by' => $actorId];
        }
        if ($cents > $this->amountInCents($paymentAmount)) {
            throw ValidationException::withMessages(['allocations' => 'Le total réparti dépasse le montant du règlement.']);
        }

        return $rows;
    }

    private function assertInvoiceBalance(int $invoiceId, int $customerId, string $currency, float $amount, bool $lock): void
    {
        $invoice = $this->repository->invoiceForAllocation($invoiceId, $lock);
        if ($invoice === null || (int) $invoice->customer_id !== $customerId || $invoice->currency !== $currency || $invoice->status !== CustomerInvoiceStatus::Validated) {
            throw ValidationException::withMessages(['allocations' => 'La facture doit être validée et appartenir au client et à la devise du règlement.']);
        }
        $paidCents = $this->amountInCents($this->repository->validatedAllocatedAmount($invoiceId));
        $creditedCents = $this->amountInCents((float) $invoice->creditNotes()->where('status', 'VALIDATED')->sum('total_amount'));
        $remainingCents = $this->amountInCents((float) $invoice->total_amount) - $paidCents - $creditedCents;
        if ($this->amountInCents($amount) > $remainingCents) {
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
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }
    }
}
