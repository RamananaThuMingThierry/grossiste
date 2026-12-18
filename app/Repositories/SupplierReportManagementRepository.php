<?php

namespace App\Repositories;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierCreditNoteStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentStatus;
use App\Interfaces\SupplierReportManagementInterface;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class SupplierReportManagementRepository implements SupplierReportManagementInterface
{
    public function summary(array $filters): array
    {
        $summary = [];
        $sources = $this->reportSources();

        foreach ($sources as $source) {
            $totals = $this->aggregateByCurrency($source['table'], $source['date'], $source['amount'], $source['status'], $filters);

            foreach ($totals as $total) {
                $currency = $total->currency;
                $summary[$currency] ??= [
                    'currency' => $currency,
                    'orders_count' => 0,
                    'orders_total' => 0.0,
                    'invoices_count' => 0,
                    'invoices_total' => 0.0,
                    'payments_count' => 0,
                    'payments_total' => 0.0,
                    'credits_count' => 0,
                    'credits_total' => 0.0,
                ];
                $summary[$currency][$source['prefix'].'_count'] = (int) $total->documents;
                $summary[$currency][$source['prefix'].'_total'] = (float) $total->total;
            }
        }

        ksort($summary);

        return $summary;
    }

    public function monthlyTotals(array $filters): Collection
    {
        $totals = collect();

        foreach ($this->reportSources() as $source) {
            $rows = $this->monthlyAggregate($source['table'], $source['date'], $source['amount'], $source['status'], $filters);

            foreach ($rows as $row) {
                $key = $row->period.'|'.$row->currency;
                $monthlyTotal = $totals->get($key, [
                    'period' => $row->period,
                    'currency' => $row->currency,
                    'orders_total' => 0.0,
                    'invoices_total' => 0.0,
                    'payments_total' => 0.0,
                    'credits_total' => 0.0,
                ]);
                $monthlyTotal[$source['prefix'].'_total'] = (float) $row->total;
                $totals->put($key, $monthlyTotal);
            }
        }

        return $totals->sortBy(fn (array $row): string => $row['period'].'|'.$row['currency'])->values();
    }

    public function paginateSupplierRows(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->supplierRows($filters)
            ->orderByDesc('invoices_total')
            ->orderBy('suppliers.name')
            ->orderBy('report_keys.currency')
            ->paginate($perPage);
    }

    public function exportSupplierRows(array $filters): LazyCollection
    {
        return $this->supplierRows($filters)
            ->orderByDesc('invoices_total')
            ->orderBy('suppliers.name')
            ->orderBy('report_keys.currency')
            ->cursor();
    }

    public function activeSuppliers(): Collection
    {
        return Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function activeSupplierExists(int $supplierId): bool
    {
        return Supplier::query()->where('is_active', true)->whereKey($supplierId)->exists();
    }

    /** @param array<string, int|string> $filters */
    private function supplierRows(array $filters): Builder
    {
        $sources = $this->reportSources();
        $aggregates = [];

        foreach ($sources as $key => $source) {
            $aggregates[$key] = $this->aggregateBySupplierAndCurrency(
                $source['table'],
                $source['date'],
                $source['amount'],
                $source['status'],
                $filters,
            );
        }

        $keys = $this->documentKeys($sources['orders'], $filters);
        foreach (array_slice($sources, 1) as $source) {
            $keys->union($this->documentKeys($source, $filters));
        }

        return DB::query()
            ->fromSub($keys, 'report_keys')
            ->join('suppliers', 'suppliers.id', '=', 'report_keys.supplier_id')
            ->leftJoinSub($aggregates['orders'], 'order_totals', function (Builder $join): void {
                $join->on('order_totals.supplier_id', '=', 'report_keys.supplier_id')
                    ->on('order_totals.currency', '=', 'report_keys.currency');
            })
            ->leftJoinSub($aggregates['invoices'], 'invoice_totals', function (Builder $join): void {
                $join->on('invoice_totals.supplier_id', '=', 'report_keys.supplier_id')
                    ->on('invoice_totals.currency', '=', 'report_keys.currency');
            })
            ->leftJoinSub($aggregates['payments'], 'payment_totals', function (Builder $join): void {
                $join->on('payment_totals.supplier_id', '=', 'report_keys.supplier_id')
                    ->on('payment_totals.currency', '=', 'report_keys.currency');
            })
            ->leftJoinSub($aggregates['credits'], 'credit_totals', function (Builder $join): void {
                $join->on('credit_totals.supplier_id', '=', 'report_keys.supplier_id')
                    ->on('credit_totals.currency', '=', 'report_keys.currency');
            })
            ->when(isset($filters['supplier_id']), fn (Builder $query) => $query->where('report_keys.supplier_id', $filters['supplier_id']))
            ->when(isset($filters['currency']), fn (Builder $query) => $query->where('report_keys.currency', $filters['currency']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('suppliers.code', 'like', "%{$search}%")
                        ->orWhere('suppliers.name', 'like', "%{$search}%");
                });
            })
            ->select([
                'report_keys.supplier_id',
                'report_keys.currency',
                'suppliers.code as supplier_code',
                'suppliers.name as supplier_name',
            ])
            ->selectRaw('COALESCE(order_totals.documents, 0) AS orders_count')
            ->selectRaw('COALESCE(order_totals.total, 0) AS orders_total')
            ->selectRaw('COALESCE(invoice_totals.documents, 0) AS invoices_count')
            ->selectRaw('COALESCE(invoice_totals.total, 0) AS invoices_total')
            ->selectRaw('COALESCE(payment_totals.documents, 0) AS payments_count')
            ->selectRaw('COALESCE(payment_totals.total, 0) AS payments_total')
            ->selectRaw('COALESCE(credit_totals.documents, 0) AS credits_count')
            ->selectRaw('COALESCE(credit_totals.total, 0) AS credits_total');
    }

    /** @param array<string, int|string> $filters */
    private function aggregateBySupplierAndCurrency(string $table, string $dateColumn, string $amountColumn, string $status, array $filters): Builder
    {
        return $this->baseReportQuery($table, $dateColumn, $status, $filters)
            ->select('supplier_id', 'currency')
            ->selectRaw('COUNT(*) AS documents')
            ->selectRaw("COALESCE(SUM({$amountColumn}), 0) AS total")
            ->groupBy('supplier_id', 'currency');
    }

    /** @param array<string, int|string> $filters */
    private function documentKeys(array $source, array $filters): Builder
    {
        return $this->baseReportQuery($source['table'], $source['date'], $source['status'], $filters)
            ->select('supplier_id', 'currency')
            ->distinct();
    }

    /** @param array<string, int|string> $filters */
    private function aggregateByCurrency(string $table, string $dateColumn, string $amountColumn, string $status, array $filters): Collection
    {
        return $this->baseReportQuery($table, $dateColumn, $status, $filters)
            ->select('currency')
            ->selectRaw('COUNT(*) AS documents')
            ->selectRaw("COALESCE(SUM({$amountColumn}), 0) AS total")
            ->groupBy('currency')
            ->get();
    }

    /** @param array<string, int|string> $filters */
    private function monthlyAggregate(string $table, string $dateColumn, string $amountColumn, string $status, array $filters): Collection
    {
        return $this->baseReportQuery($table, $dateColumn, $status, $filters)
            ->select('currency')
            ->selectRaw("DATE_FORMAT({$dateColumn}, '%Y-%m') AS period")
            ->selectRaw("COALESCE(SUM({$amountColumn}), 0) AS total")
            ->groupBy('currency', 'period')
            ->get();
    }

    /** @param array<string, int|string> $filters */
    private function baseReportQuery(string $table, string $dateColumn, string $status, array $filters): Builder
    {
        return DB::table($table)
            ->where('status', $status)
            ->when(isset($filters['supplier_id']), fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id']))
            ->when(isset($filters['currency']), fn (Builder $query) => $query->where('currency', $filters['currency']))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate($dateColumn, '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate($dateColumn, '<=', $date));
    }

    /** @return array<string, array{table: string, date: string, amount: string, status: string, prefix: string}> */
    private function reportSources(): array
    {
        return [
            'orders' => ['table' => 'purchase_orders', 'date' => 'order_date', 'amount' => 'document_total', 'status' => PurchaseOrderStatus::VALIDATED->value, 'prefix' => 'orders'],
            'invoices' => ['table' => 'supplier_invoices', 'date' => 'invoice_date', 'amount' => 'total_amount', 'status' => SupplierInvoiceStatus::Validated->value, 'prefix' => 'invoices'],
            'payments' => ['table' => 'supplier_payments', 'date' => 'payment_date', 'amount' => 'amount', 'status' => SupplierPaymentStatus::Validated->value, 'prefix' => 'payments'],
            'credits' => ['table' => 'supplier_credit_notes', 'date' => 'credit_note_date', 'amount' => 'total_amount', 'status' => SupplierCreditNoteStatus::Validated->value, 'prefix' => 'credits'],
        ];
    }
}
