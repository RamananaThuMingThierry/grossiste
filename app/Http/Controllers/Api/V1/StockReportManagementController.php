<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockReportManagement\StockReportIndexRequest;
use App\Services\CategoryManagementService;
use App\Services\StockReportManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;

class StockReportManagementController extends Controller
{
    public function index(StockReportIndexRequest $request, StockReportManagementService $service, CategoryManagementService $categoryService): JsonResponse
    {
        $filters = $request->validated();
        $report = $service->report($filters, (int) ($filters['per_page'] ?? 10));
        $rows = $report['rows'];

        return response()->json([
            'summary' => [...$report['summary'], ...$report['inventory']],
            'timeline' => $report['timeline']->map(fn (object $row): array => [
                'date' => $row->report_date,
                'inbound_quantity' => (float) $row->inbound_quantity,
                'outbound_quantity' => (float) $row->outbound_quantity,
                'movement_count' => (int) $row->movement_count,
            ])->values(),
            'warehouse_summary' => $report['warehouses']->map(fn (object $row): array => [
                'warehouse' => ['encrypted_id' => Crypt::encryptString((string) $row->warehouse_id), 'code' => $row->warehouse_code, 'name' => $row->warehouse_name],
                'available_quantity' => (float) $row->available_quantity,
                'damaged_quantity' => (float) $row->damaged_quantity,
                'stock_value' => (float) $row->stock_value,
                'product_count' => (int) $row->product_count,
            ])->values(),
            'top_products' => $report['top_products']->map(fn (object $row): array => [
                'product' => ['encrypted_id' => Crypt::encryptString((string) $row->product_id), 'code' => $row->product_code, 'name' => $row->product_name],
                'quantity' => (float) $row->quantity,
                'movement_count' => (int) $row->movement_count,
            ])->values(),
            'data' => collect($rows->items())->map(fn (object $row): array => $this->rowPayload($row))->values(),
            'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
            'warehouses' => $report['warehouse_options'],
            'currency' => $categoryService->productCurrency(),
        ]);
    }

    /** @return array<string, mixed> */
    private function rowPayload(object $row): array
    {
        $status = match (true) {
            (float) $row->quantity <= 0 => 'OUT_OF_STOCK',
            (float) $row->quantity <= (float) $row->minimum_quantity => 'LOW_STOCK',
            $row->maximum_quantity !== null && (float) $row->quantity > (float) $row->maximum_quantity => 'OVERSTOCK',
            default => 'NORMAL',
        };

        return [
            'key' => $row->stock_id,
            'product' => ['encrypted_id' => Crypt::encryptString((string) $row->product_id), 'code' => $row->product_code, 'name' => $row->product_name, 'base_unit' => $row->base_unit],
            'warehouse' => ['encrypted_id' => Crypt::encryptString((string) $row->warehouse_id), 'code' => $row->warehouse_code, 'name' => $row->warehouse_name],
            'quantity' => (float) $row->quantity,
            'damaged_quantity' => (float) $row->damaged_quantity,
            'minimum_quantity' => (float) $row->minimum_quantity,
            'maximum_quantity' => $row->maximum_quantity === null ? null : (float) $row->maximum_quantity,
            'average_cost' => (float) $row->average_cost,
            'stock_value' => (float) $row->quantity * (float) $row->average_cost,
            'inbound_quantity' => (float) $row->inbound_quantity,
            'outbound_quantity' => (float) $row->outbound_quantity,
            'net_quantity' => (float) $row->net_quantity,
            'movement_count' => (int) $row->movement_count,
            'status' => $status,
        ];
    }
}
