<?php

namespace App\Repositories;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierCreditNoteStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentStatus;
use App\Interfaces\PurchaseDashboardManagementInterface;
use App\Models\Supplier;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseDashboardManagementRepository implements PurchaseDashboardManagementInterface
{
    public function workflowSummary(): array
    {
        return [
            'active_suppliers' => Supplier::query()->where('is_active', true)->count(),
            'pending_orders' => DB::table('purchase_orders')->where('status', PurchaseOrderStatus::DRAFT->value)->count(),
            'pending_receipts' => DB::table('goods_receipts')->where('status', 'DRAFT')->count(),
            'pending_invoices' => DB::table('supplier_invoices')->where('status', SupplierInvoiceStatus::Draft->value)->count(),
            'pending_payments' => DB::table('supplier_payments')->where('status', SupplierPaymentStatus::Draft->value)->count(),
            'pending_returns' => DB::table('supplier_returns')->where('status', 'DRAFT')->count(),
            'pending_credit_notes' => DB::table('supplier_credit_notes')->where('status', SupplierCreditNoteStatus::Draft->value)->count(),
        ];
    }

    public function financialSummary(array $filters): array
    {
        $summary = [];

        foreach ($this->financialSources() as $source) {
            $rows = DB::table($source['table'])
                ->where('status', $source['status'])
                ->whereDate($source['date'], '>=', $filters['date_from'])
                ->whereDate($source['date'], '<=', $filters['date_to'])
                ->select('currency')
                ->selectRaw('COUNT(*) AS documents')
                ->selectRaw("COALESCE(SUM({$source['amount']}), 0) AS total")
                ->groupBy('currency')
                ->get();

            foreach ($rows as $row) {
                $summary[$row->currency] ??= [
                    'currency' => $row->currency,
                    'orders_count' => 0,
                    'orders_total' => 0.0,
                    'invoices_count' => 0,
                    'invoices_total' => 0.0,
                    'payments_count' => 0,
                    'payments_total' => 0.0,
                    'credits_count' => 0,
                    'credits_total' => 0.0,
                ];
                $summary[$row->currency][$source['prefix'].'_count'] = (int) $row->documents;
                $summary[$row->currency][$source['prefix'].'_total'] = (float) $row->total;
            }
        }

        ksort($summary);

        return $summary;
    }

    public function monthlyTrend(array $filters): Collection
    {
        $trend = [];

        foreach ($this->financialSources() as $source) {
            $rows = DB::table($source['table'])
                ->where('status', $source['status'])
                ->whereDate($source['date'], '>=', $filters['date_from'])
                ->whereDate($source['date'], '<=', $filters['date_to'])
                ->select('currency')
                ->selectRaw("DATE_FORMAT({$source['date']}, '%Y-%m') AS period")
                ->selectRaw("COALESCE(SUM({$source['amount']}), 0) AS total")
                ->groupBy('currency', 'period')
                ->get();

            foreach ($rows as $row) {
                $key = $row->period.'|'.$row->currency;
                $trend[$key] ??= [
                    'period' => $row->period,
                    'currency' => $row->currency,
                    'orders_total' => 0.0,
                    'invoices_total' => 0.0,
                    'payments_total' => 0.0,
                    'credits_total' => 0.0,
                ];
                $trend[$key][$source['prefix'].'_total'] = (float) $row->total;
            }
        }

        ksort($trend);

        return collect(array_values($trend));
    }

    public function overdueBalances(): Collection
    {
        $validatedPayments = DB::table('supplier_payment_allocations')
            ->join('supplier_payments', 'supplier_payments.id', '=', 'supplier_payment_allocations.supplier_payment_id')
            ->where('supplier_payments.status', SupplierPaymentStatus::Validated->value)
            ->select('supplier_payment_allocations.supplier_invoice_id')
            ->selectRaw('SUM(supplier_payment_allocations.amount) AS paid_total')
            ->groupBy('supplier_payment_allocations.supplier_invoice_id');
        $validatedCredits = DB::table('supplier_credit_notes')
            ->where('status', SupplierCreditNoteStatus::Validated->value)
            ->whereNotNull('supplier_invoice_id')
            ->select('supplier_invoice_id')
            ->selectRaw('SUM(total_amount) AS credited_total')
            ->groupBy('supplier_invoice_id');

        return DB::table('supplier_invoices')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_invoices.supplier_id')
            ->leftJoinSub($validatedPayments, 'payment_totals', function (JoinClause $join): void {
                $join->on('payment_totals.supplier_invoice_id', '=', 'supplier_invoices.id');
            })
            ->leftJoinSub($validatedCredits, 'credit_totals', function (JoinClause $join): void {
                $join->on('credit_totals.supplier_invoice_id', '=', 'supplier_invoices.id');
            })
            ->where('supplier_invoices.status', SupplierInvoiceStatus::Validated->value)
            ->whereDate('supplier_invoices.due_date', '<', today()->toDateString())
            ->select('supplier_invoices.currency')
            ->selectRaw('SUM(CASE WHEN supplier_invoices.total_amount - COALESCE(payment_totals.paid_total, 0) - COALESCE(credit_totals.credited_total, 0) > 0 THEN 1 ELSE 0 END) AS invoice_count')
            ->selectRaw('SUM(GREATEST(supplier_invoices.total_amount - COALESCE(payment_totals.paid_total, 0) - COALESCE(credit_totals.credited_total, 0), 0)) AS outstanding_total')
            ->groupBy('supplier_invoices.currency')
            ->havingRaw('outstanding_total > 0')
            ->orderBy('supplier_invoices.currency')
            ->get();
    }

    public function recentOrders(): Collection
    {
        return DB::table('purchase_orders')
            ->join('suppliers', 'suppliers.id', '=', 'purchase_orders.supplier_id')
            ->orderByDesc('purchase_orders.order_date')
            ->orderByDesc('purchase_orders.id')
            ->limit(6)
            ->get([
                'purchase_orders.reference',
                'purchase_orders.order_date AS document_date',
                'purchase_orders.status',
                'purchase_orders.document_total AS amount',
                'purchase_orders.currency',
                'suppliers.code AS supplier_code',
                'suppliers.name AS supplier_name',
            ]);
    }

    public function recentReceipts(): Collection
    {
        return DB::table('goods_receipts')
            ->join('suppliers', 'suppliers.id', '=', 'goods_receipts.supplier_id')
            ->orderByDesc('goods_receipts.receipt_date')
            ->orderByDesc('goods_receipts.id')
            ->limit(6)
            ->get([
                'goods_receipts.reference',
                'goods_receipts.receipt_date AS document_date',
                'goods_receipts.status',
                'suppliers.code AS supplier_code',
                'suppliers.name AS supplier_name',
            ]);
    }

    public function recentInvoices(): Collection
    {
        return DB::table('supplier_invoices')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_invoices.supplier_id')
            ->orderByDesc('supplier_invoices.invoice_date')
            ->orderByDesc('supplier_invoices.id')
            ->limit(6)
            ->get([
                'supplier_invoices.reference',
                'supplier_invoices.invoice_number',
                'supplier_invoices.invoice_date AS document_date',
                'supplier_invoices.status',
                'supplier_invoices.total_amount AS amount',
                'supplier_invoices.currency',
                'suppliers.code AS supplier_code',
                'suppliers.name AS supplier_name',
            ]);
    }

    /** @return array<string, array{table: string, date: string, amount: string, status: string, prefix: string}> */
    private function financialSources(): array
    {
        return [
            'orders' => ['table' => 'purchase_orders', 'date' => 'order_date', 'amount' => 'document_total', 'status' => PurchaseOrderStatus::VALIDATED->value, 'prefix' => 'orders'],
            'invoices' => ['table' => 'supplier_invoices', 'date' => 'invoice_date', 'amount' => 'total_amount', 'status' => SupplierInvoiceStatus::Validated->value, 'prefix' => 'invoices'],
            'payments' => ['table' => 'supplier_payments', 'date' => 'payment_date', 'amount' => 'amount', 'status' => SupplierPaymentStatus::Validated->value, 'prefix' => 'payments'],
            'credits' => ['table' => 'supplier_credit_notes', 'date' => 'credit_note_date', 'amount' => 'total_amount', 'status' => SupplierCreditNoteStatus::Validated->value, 'prefix' => 'credits'],
        ];
    }
}
