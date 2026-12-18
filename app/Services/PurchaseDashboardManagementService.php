<?php

namespace App\Services;

use App\Interfaces\PurchaseDashboardManagementInterface;

class PurchaseDashboardManagementService
{
    public function __construct(private PurchaseDashboardManagementInterface $repository) {}

    /** @param array{date_from: string, date_to: string} $filters
     * @return array<string, mixed>
     */
    public function dashboard(array $filters): array
    {
        return [
            'workflow' => $this->repository->workflowSummary(),
            'financial_summary' => $this->repository->financialSummary($filters),
            'monthly_trend' => $this->repository->monthlyTrend($filters),
            'overdue_balances' => $this->repository->overdueBalances(),
            'recent_orders' => $this->repository->recentOrders(),
            'recent_receipts' => $this->repository->recentReceipts(),
            'recent_invoices' => $this->repository->recentInvoices(),
            'period' => $filters,
        ];
    }
}
