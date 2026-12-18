<?php

namespace App\Interfaces;

use Illuminate\Support\Collection;

interface PurchaseDashboardManagementInterface
{
    /** @return array<string, int> */
    public function workflowSummary(): array;

    /** @param array{date_from: string, date_to: string}
     * @return array<string, array<string, int|float|string>>
     */
    public function financialSummary(array $filters): array;

    /** @param array{date_from: string, date_to: string}
     * @return Collection<int, array<string, int|float|string>>
     */
    public function monthlyTrend(array $filters): Collection;

    /** @return Collection<int, object> */
    public function overdueBalances(): Collection;

    /** @return Collection<int, object> */
    public function recentOrders(): Collection;

    /** @return Collection<int, object> */
    public function recentReceipts(): Collection;

    /** @return Collection<int, object> */
    public function recentInvoices(): Collection;
}
