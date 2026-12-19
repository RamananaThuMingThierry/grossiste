<?php

namespace App\Services;

use App\Enums\CustomerAccountMovementType;
use App\Interfaces\CustomerAccountManagementInterface;
use App\Interfaces\CustomerManagementInterface;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomerAccountManagementService
{
    public function __construct(
        private CustomerAccountManagementInterface $accountRepository,
        private CustomerManagementInterface $customerRepository,
    ) {}

    /** @return list<CustomerAccount> */
    public function accounts(string $encryptedCustomerId): array
    {
        return $this->accountRepository->accountsForCustomer($this->findCustomer($encryptedCustomerId));
    }

    /** @param array<string, mixed> $data */
    public function createAccount(string $encryptedCustomerId, array $data): CustomerAccount
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $currency = strtoupper($data['currency']);

        if (collect($this->accountRepository->accountsForCustomer($customer))->contains(fn (CustomerAccount $account): bool => $account->currency === $currency)) {
            throw ValidationException::withMessages(['currency' => 'Un compte existe déjà pour cette devise.']);
        }

        return $this->accountRepository->createAccount($customer, [
            'currency' => $currency,
            'balance' => 0,
            'is_active' => true,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function updateAccount(string $encryptedCustomerId, string $encryptedAccountId, array $data): CustomerAccount
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $account = $this->findAccount($customer, $encryptedAccountId);

        return $this->accountRepository->updateAccount($account, ['is_active' => (bool) $data['is_active']]);
    }

    /** @param array<string, mixed> $data */
    public function createMovement(string $encryptedCustomerId, string $encryptedAccountId, array $data, int $actorId): CustomerAccountMovement
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $account = $this->findAccount($customer, $encryptedAccountId);

        if (! $account->is_active) {
            throw ValidationException::withMessages(['account_encrypted_id' => 'Le compte sélectionné est inactif.']);
        }

        return DB::transaction(function () use ($customer, $account, $data, $actorId): CustomerAccountMovement {
            $lockedAccount = $this->accountRepository->accountForCustomer($customer, (int) $account->id, true)
                ?? throw ValidationException::withMessages(['account_encrypted_id' => 'Le compte sélectionné est introuvable.']);
            $type = CustomerAccountMovementType::from($data['type']);
            $amountCents = $this->toCents((string) $data['amount']);
            $isDebit = match ($type) {
                CustomerAccountMovementType::INVOICE, CustomerAccountMovementType::REFUND => true,
                CustomerAccountMovementType::PAYMENT, CustomerAccountMovementType::CREDIT_NOTE => false,
                default => $data['direction'] === 'DEBIT',
            };
            $debitCents = $isDebit ? $amountCents : 0;
            $creditCents = $isDebit ? 0 : $amountCents;
            $balanceBeforeCents = $this->toCents((string) $lockedAccount->balance);
            $balanceAfterCents = $balanceBeforeCents + $debitCents - $creditCents;
            $debit = $this->fromCents($debitCents);
            $credit = $this->fromCents($creditCents);
            $balanceBefore = $this->fromCents($balanceBeforeCents);
            $balanceAfter = $this->fromCents($balanceAfterCents);
            $movement = $this->accountRepository->createMovement($lockedAccount, [
                'reference' => 'CUS-MOV-'.Str::upper(Str::uuid()->toString()),
                'type' => $type->value,
                'debit' => $debit,
                'credit' => $credit,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'document_reference' => $data['document_reference'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'occurred_at' => $data['occurred_at'],
                'created_by' => $actorId,
            ]);
            $this->accountRepository->updateAccount($lockedAccount, ['balance' => $balanceAfter, 'last_movement_at' => $data['occurred_at']]);

            return $movement;
        });
    }

    private function findCustomer(string $encryptedCustomerId): Customer
    {
        $customerId = $this->decryptId($encryptedCustomerId, 'customer_encrypted_id');

        return $this->customerRepository->customerById($customerId)
            ?? throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est introuvable.']);
    }

    private function findAccount(Customer $customer, string $encryptedAccountId): CustomerAccount
    {
        $accountId = $this->decryptId($encryptedAccountId, 'account_encrypted_id');

        return $this->accountRepository->accountForCustomer($customer, $accountId)
            ?? throw ValidationException::withMessages(['account_encrypted_id' => 'Le compte sélectionné est introuvable pour ce client.']);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }

    private function toCents(string $amount): int
    {
        if (! preg_match('/^(-?)(\d{1,16})(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être positif et comporter au maximum deux décimales.']);
        }

        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '', 2, '0');

        return $matches[1] === '-' ? -$cents : $cents;
    }

    private function fromCents(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);

        return $sign.intdiv($absoluteAmount, 100).'.'.str_pad((string) ($absoluteAmount % 100), 2, '0', STR_PAD_LEFT);
    }
}
