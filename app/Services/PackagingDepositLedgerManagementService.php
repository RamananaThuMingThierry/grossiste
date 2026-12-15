<?php

namespace App\Services;

use App\Interfaces\PackagingDepositLedgerManagementInterface;
use App\Models\DepositLedger;
use App\Models\Packaging;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingDepositLedgerManagementService
{
    public function __construct(private PackagingDepositLedgerManagementInterface $depositLedgerRepository) {}

    /** @param array<string, int|string> $filters */
    public function ledgers(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['packaging_encrypted_id'])) {
            $packagingId = $this->decryptPackagingId($filters['packaging_encrypted_id']);

            if (! $this->depositLedgerRepository->packagingExists($packagingId)) {
                throw ValidationException::withMessages([
                    'packaging_encrypted_id' => 'L’emballage sélectionné est introuvable.',
                ]);
            }

            $filters['packaging_id'] = $packagingId;
        }

        return $this->depositLedgerRepository->paginateLedgers($filters, $perPage);
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    public function packagingOptions(): Collection
    {
        return $this->depositLedgerRepository->activeDepositPackagings()
            ->map(fn (Packaging $packaging): array => [
                'encrypted_id' => $packaging->encrypted_id,
                'code' => $packaging->code,
                'name' => $packaging->name,
            ])
            ->values();
    }

    /** @param array<string, int|string|null> $attributes */
    public function recordChange(array $attributes): DepositLedger
    {
        return $this->depositLedgerRepository->createLedger($attributes);
    }

    public function companyCurrency(): string
    {
        return $this->depositLedgerRepository->companyCurrency();
    }

    private function decryptPackagingId(string $encryptedId): int
    {
        try {
            $packagingId = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'packaging_encrypted_id' => 'L’emballage sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($packagingId)) {
            throw ValidationException::withMessages([
                'packaging_encrypted_id' => 'L’emballage sélectionné est invalide.',
            ]);
        }

        return (int) $packagingId;
    }
}
