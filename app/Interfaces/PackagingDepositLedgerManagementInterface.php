<?php

namespace App\Interfaces;

use App\Models\DepositLedger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingDepositLedgerManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateLedgers(array $filters, int $perPage): LengthAwarePaginator;

    public function packagingExists(int $packagingId): bool;

    public function activeDepositPackagings(): Collection;

    public function companyCurrency(): string;

    /** @param array<string, int|string|null> $attributes */
    public function createLedger(array $attributes): DepositLedger;
}
