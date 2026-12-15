<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingStockManagement\PackagingStockIndexRequest;
use App\Models\PackagingStock;
use App\Services\PackagingStockManagementService;
use Illuminate\Http\JsonResponse;

class PackagingStockManagementController extends Controller
{
    public function index(
        PackagingStockIndexRequest $request,
        PackagingStockManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $stocks = $service->stocks($filters, (int) ($filters['per_page'] ?? 10));

        return response()->json([
            'data' => collect($stocks->items())
                ->map(fn (PackagingStock $stock): array => $this->stockPayload($stock))
                ->values(),
            'meta' => [
                'current_page' => $stocks->currentPage(),
                'last_page' => $stocks->lastPage(),
                'total' => $stocks->total(),
            ],
            'warehouses' => $service->warehouseOptions(),
            'summary' => $service->summary($filters['warehouse_encrypted_id'] ?? null),
        ]);
    }

    /** @return array<string, mixed> */
    private function stockPayload(PackagingStock $stock): array
    {
        return [
            'warehouse' => [
                'encrypted_id' => $stock->warehouse->encrypted_id,
                'code' => $stock->warehouse->code,
                'name' => $stock->warehouse->name,
            ],
            'packaging' => [
                'encrypted_id' => $stock->packaging->encrypted_id,
                'code' => $stock->packaging->code,
                'name' => $stock->packaging->name,
                'size' => $stock->packaging->size,
                'material' => $stock->packaging->material,
            ],
            'full_quantity' => $stock->full_quantity,
            'empty_quantity' => $stock->empty_quantity,
            'damaged_quantity' => $stock->damaged_quantity,
            'minimum_quantity' => $stock->minimum_quantity,
            'available_quantity' => $stock->full_quantity + $stock->empty_quantity,
            'is_low_stock' => $stock->full_quantity + $stock->empty_quantity <= $stock->minimum_quantity,
            'last_counted_at' => $stock->last_counted_at?->toIso8601String(),
        ];
    }
}
