<?php

namespace App\Repositories;

use App\Interfaces\PackagingDepositLedgerManagementInterface;
use App\Models\CompanySetting;
use App\Models\DepositLedger;
use App\Models\Packaging;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PackagingDepositLedgerManagementRepository implements PackagingDepositLedgerManagementInterface
{
    public function paginateLedgers(array $filters, int $perPage): LengthAwarePaginator
    {
        return DepositLedger::query()
            ->with(['packaging:id,code,name,size', 'changedBy:id,name,matricule'])
            ->when(isset($filters['packaging_id']), fn (Builder $query) => $query->where('packaging_id', $filters['packaging_id']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('effective_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('effective_at', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('packaging', function (Builder $packagingQuery) use ($search): void {
                            $packagingQuery->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('changedBy', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('matricule', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function packagingExists(int $packagingId): bool
    {
        return Packaging::withTrashed()->whereKey($packagingId)->exists();
    }

    public function activeDepositPackagings(): Collection
    {
        return Packaging::query()
            ->where('is_active', true)
            ->where('is_deposit_required', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function companyCurrency(): string
    {
        return CompanySetting::query()->value('currency') ?: 'MGA';
    }

    public function createLedger(array $attributes): DepositLedger
    {
        return DepositLedger::query()->create($attributes);
    }
}
