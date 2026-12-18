<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StockAlertSeverity;
use App\Enums\StockAlertType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StockAlertManagement\StockAlertIndexRequest;
use App\Services\StockAlertManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;

class StockAlertManagementController extends Controller
{
    public function index(StockAlertIndexRequest $request, StockAlertManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $result = $service->index($filters, (int) ($filters['per_page'] ?? 10));
        $alerts = $result['alerts'];

        return response()->json([
            'data' => collect($alerts->items())->map(fn (object $alert): array => $this->alertPayload($alert))->values(),
            'meta' => ['current_page' => $alerts->currentPage(), 'last_page' => $alerts->lastPage(), 'total' => $alerts->total()],
            'summary' => $result['summary'],
            'warehouses' => $result['warehouses'],
            'types' => $result['types'],
            'severities' => $result['severities'],
        ]);
    }

    /** @return array<string, mixed> */
    private function alertPayload(object $alert): array
    {
        $type = StockAlertType::from($alert->type);
        $quantity = (float) $alert->quantity;
        $damaged = (float) $alert->damaged_quantity;
        $minimum = (float) $alert->minimum_quantity;
        $maximum = $alert->maximum_quantity === null ? null : (float) $alert->maximum_quantity;
        $description = match ($type) {
            StockAlertType::LOW_STOCK => sprintf('Disponible : %s · seuil minimum : %s.', $this->formatQuantity($quantity), $this->formatQuantity($minimum)),
            StockAlertType::OUT_OF_STOCK => 'Aucune quantité disponible dans cet entrepôt.',
            StockAlertType::OVERSTOCK => sprintf('Disponible : %s · seuil maximum : %s.', $this->formatQuantity($quantity), $this->formatQuantity($maximum ?? 0)),
            StockAlertType::DAMAGED_STOCK => sprintf('%s unité(s) endommagée(s).', $this->formatQuantity($damaged)),
            StockAlertType::INVENTORY_DISCREPANCY => 'Un écart a été détecté lors du dernier inventaire.',
        };

        return [
            'key' => $alert->alert_key,
            'type' => $type->value,
            'type_label' => $type->label(),
            'severity' => $alert->severity,
            'severity_label' => StockAlertSeverity::from($alert->severity)->label(),
            'description' => $description,
            'product' => [
                'encrypted_id' => Crypt::encryptString((string) $alert->product_id),
                'code' => $alert->product_code,
                'name' => $alert->product_name,
                'base_unit' => $alert->base_unit,
            ],
            'stock_encrypted_id' => Crypt::encryptString((string) $alert->stock_id),
            'warehouse' => [
                'encrypted_id' => Crypt::encryptString((string) $alert->warehouse_id),
                'code' => $alert->warehouse_code,
                'name' => $alert->warehouse_name,
            ],
            'quantity' => $alert->quantity,
            'damaged_quantity' => $alert->damaged_quantity,
            'minimum_quantity' => $alert->minimum_quantity,
            'maximum_quantity' => $alert->maximum_quantity,
            'detected_at' => $alert->detected_at,
        ];
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 6, ',', ' '), '0'), ',');
    }
}
