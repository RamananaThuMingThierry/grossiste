<?php

namespace App\Services;

use App\Interfaces\PackagingAlertManagementInterface;
use App\Interfaces\PackagingDashboardManagementInterface;
use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingDashboardManagementService
{
    public function __construct(
        private PackagingDashboardManagementInterface $packagingDashboardRepository,
        private PackagingAlertManagementInterface $packagingAlertRepository,
    ) {}

    /** @return array<string, mixed> */
    public function dashboard(?string $encryptedWarehouseId): array
    {
        $warehouseId = $this->normalizeWarehouseId($encryptedWarehouseId);
        $filters = $warehouseId === null ? [] : ['warehouse_id' => $warehouseId];
        $trendByDate = $this->packagingDashboardRepository->movementTrend($warehouseId)
            ->keyBy('movement_date');
        $today = CarbonImmutable::today();
        $trend = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($today, $trendByDate): array {
                $date = $today->subDays($daysAgo)->toDateString();
                $row = $trendByDate->get($date);

                return [
                    'date' => $date,
                    'label' => $today->subDays($daysAgo)->locale('fr')->isoFormat('ddd D MMM'),
                    'inbound' => (int) ($row->inbound ?? 0),
                    'losses' => (int) ($row->losses ?? 0),
                    'damages' => (int) ($row->damages ?? 0),
                    'movement_count' => (int) ($row->movement_count ?? 0),
                ];
            });

        return [
            'summary' => $this->packagingDashboardRepository->summary($warehouseId),
            'alerts' => $this->packagingAlertRepository->alertSummary($filters),
            'warehouses' => $this->warehouseOptions(),
            'warehouse_summaries' => $this->packagingDashboardRepository->warehouseSummaries($warehouseId)
                ->map(fn (object $warehouse): array => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                    'references_count' => (int) $warehouse->references_count,
                    'full' => (int) $warehouse->full_quantity_total,
                    'empty' => (int) $warehouse->empty_quantity_total,
                    'damaged' => (int) $warehouse->damaged_quantity_total,
                    'low_stock' => (int) $warehouse->low_stock,
                ])
                ->values(),
            'movement_trend' => $trend,
            'recent_movements' => $this->packagingDashboardRepository->recentMovements($warehouseId),
        ];
    }

    /** @return Collection<int, array{encrypted_id: string, code: string, name: string}> */
    private function warehouseOptions(): Collection
    {
        return $this->packagingDashboardRepository->activeWarehouses()
            ->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])
            ->values();
    }

    private function normalizeWarehouseId(?string $encryptedWarehouseId): ?int
    {
        if ($encryptedWarehouseId === null || $encryptedWarehouseId === '') {
            return null;
        }

        try {
            $warehouseId = Crypt::decryptString($encryptedWarehouseId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($warehouseId)) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est invalide.',
            ]);
        }

        if ($this->packagingDashboardRepository->activeWarehouseById((int) $warehouseId) === null) {
            throw ValidationException::withMessages([
                'warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.',
            ]);
        }

        return (int) $warehouseId;
    }
}
