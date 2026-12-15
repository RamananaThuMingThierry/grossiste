<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingReportManagement\PackagingReportIndexRequest;
use App\Services\PackagingReportManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackagingReportManagementController extends Controller
{
    public function index(
        PackagingReportIndexRequest $request,
        PackagingReportManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $rows = $service->rows($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($rows->items())
                ->map(fn (object $row): array => $this->rowPayload($row))
                ->values(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
            'summary' => $service->summary($filters),
            'warehouses' => $service->warehouseOptions(),
            'abilities' => [
                'export' => $actor->can('packaging.reports.export'),
            ],
        ]);
    }

    public function export(
        PackagingReportIndexRequest $request,
        PackagingReportManagementService $service,
    ): StreamedResponse {
        $filters = $request->validated();
        $rows = $service->exportRows($filters);
        $startDate = $filters['date_from'] ?? 'all';
        $endDate = $filters['date_to'] ?? 'all';

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Dépôt',
                'Code dépôt',
                'Emballage',
                'Code emballage',
                'Pleins',
                'Vides',
                'Endommagés',
                'Stock minimum',
                'Entrées période',
                'Pertes période',
                'Casses période',
                'Corrections période',
                'Mouvements période',
            ], ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($output, [
                    $this->safeCsvValue($row->warehouse_name),
                    $this->safeCsvValue($row->warehouse_code),
                    $this->safeCsvValue($row->packaging_name),
                    $this->safeCsvValue($row->packaging_code),
                    $row->full_quantity,
                    $row->empty_quantity,
                    $row->damaged_quantity,
                    $row->minimum_quantity,
                    $row->inbound_quantity,
                    $row->loss_quantity,
                    $row->damage_movement_quantity,
                    $row->correction_quantity,
                    $row->movement_count,
                ], ';', '"', '\\');
            }

            fclose($output);
        }, "rapport-emballages-{$startDate}-{$endDate}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array<string, mixed> */
    private function rowPayload(object $row): array
    {
        $availableQuantity = (int) $row->full_quantity + (int) $row->empty_quantity;

        return [
            'key' => $row->warehouse_id.'-'.$row->packaging_id,
            'warehouse' => [
                'encrypted_id' => Crypt::encryptString((string) $row->warehouse_id),
                'code' => $row->warehouse_code,
                'name' => $row->warehouse_name,
            ],
            'packaging' => [
                'encrypted_id' => Crypt::encryptString((string) $row->packaging_id),
                'code' => $row->packaging_code,
                'name' => $row->packaging_name,
                'size' => $row->packaging_size,
            ],
            'full_quantity' => (int) $row->full_quantity,
            'empty_quantity' => (int) $row->empty_quantity,
            'damaged_quantity' => (int) $row->damaged_quantity,
            'available_quantity' => $availableQuantity,
            'minimum_quantity' => (int) $row->minimum_quantity,
            'low_stock' => $availableQuantity <= (int) $row->minimum_quantity,
            'inbound_quantity' => (int) $row->inbound_quantity,
            'loss_quantity' => (int) $row->loss_quantity,
            'damage_movement_quantity' => (int) $row->damage_movement_quantity,
            'correction_quantity' => (int) $row->correction_quantity,
            'movement_count' => (int) $row->movement_count,
        ];
    }

    private function safeCsvValue(?string $value): string
    {
        if ($value !== null && preg_match('/^[=+@\-\t\r]/u', $value) === 1) {
            return "'{$value}";
        }

        return $value ?? '';
    }
}
