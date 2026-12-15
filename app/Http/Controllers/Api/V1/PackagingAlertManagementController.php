<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PackagingAlertSeverity;
use App\Enums\PackagingAlertType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingAlertManagement\PackagingAlertIndexRequest;
use App\Services\PackagingAlertManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;

class PackagingAlertManagementController extends Controller
{
    public function index(
        PackagingAlertIndexRequest $request,
        PackagingAlertManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $alerts = $service->alerts($filters, (int) ($filters['per_page'] ?? 10));

        return response()->json([
            'data' => collect($alerts->items())
                ->map(fn (object $alert): array => $this->alertPayload($alert))
                ->values(),
            'meta' => [
                'current_page' => $alerts->currentPage(),
                'last_page' => $alerts->lastPage(),
                'total' => $alerts->total(),
            ],
            'summary' => $service->summary($filters),
            'warehouses' => $service->warehouseOptions(),
            'types' => $service->typeOptions(),
            'severities' => $service->severityOptions(),
        ]);
    }

    /** @return array<string, mixed> */
    private function alertPayload(object $alert): array
    {
        $type = PackagingAlertType::from($alert->type);
        $description = match ($type) {
            PackagingAlertType::LOW_STOCK => sprintf(
                'Stock disponible : %s, seuil minimal : %s.',
                number_format((int) $alert->full_quantity + (int) $alert->empty_quantity, 0, ',', ' '),
                number_format((int) $alert->minimum_quantity, 0, ',', ' '),
            ),
            PackagingAlertType::DAMAGED_STOCK => sprintf(
                '%s emballage(s) endommagé(s) dans ce dépôt.',
                number_format((int) $alert->damaged_quantity, 0, ',', ' '),
            ),
            PackagingAlertType::DEPOSIT_MISSING => 'Une consigne est exigée, mais son montant est nul.',
            PackagingAlertType::DEPOSIT_UNEXPECTED => sprintf(
                'Un montant de consigne de %s est défini alors qu’aucune consigne n’est exigée.',
                number_format((float) $alert->deposit_amount, 2, ',', ' '),
            ),
        };

        return [
            'key' => $alert->alert_key,
            'type' => $type->value,
            'type_label' => $type->label(),
            'severity' => $alert->severity,
            'severity_label' => PackagingAlertSeverity::from($alert->severity)->label(),
            'description' => $description,
            'packaging' => [
                'encrypted_id' => Crypt::encryptString((string) $alert->packaging_id),
                'code' => $alert->packaging_code,
                'name' => $alert->packaging_name,
                'size' => $alert->packaging_size,
            ],
            'warehouse' => $alert->warehouse_id === null ? null : [
                'encrypted_id' => Crypt::encryptString((string) $alert->warehouse_id),
                'code' => $alert->warehouse_code,
                'name' => $alert->warehouse_name,
            ],
            'full_quantity' => $alert->full_quantity === null ? null : (int) $alert->full_quantity,
            'empty_quantity' => $alert->empty_quantity === null ? null : (int) $alert->empty_quantity,
            'damaged_quantity' => $alert->damaged_quantity === null ? null : (int) $alert->damaged_quantity,
            'minimum_quantity' => $alert->minimum_quantity === null ? null : (int) $alert->minimum_quantity,
        ];
    }
}
