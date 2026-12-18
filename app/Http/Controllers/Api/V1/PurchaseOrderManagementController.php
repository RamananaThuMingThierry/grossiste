<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseOrderManagement\PurchaseOrderActionRequest;
use App\Http\Requests\PurchaseOrderManagement\PurchaseOrderIndexRequest;
use App\Http\Requests\PurchaseOrderManagement\PurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseOrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseOrderManagementController extends Controller
{
    public function index(PurchaseOrderIndexRequest $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $orders = $service->purchaseOrders($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($orders->items())
                ->map(fn (PurchaseOrder $order): array => $this->purchaseOrderPayload($order))
                ->values(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
            'abilities' => [
                'create' => $actor->can('purchase_orders.create'),
                'update' => $actor->can('purchase_orders.update'),
                'validate' => $actor->can('purchase_orders.validate'),
                'cancel' => $actor->can('purchase_orders.cancel'),
            ],
        ]);
    }

    public function options(Request $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $options = $service->options();

        return response()->json([
            'suppliers' => $options['suppliers']->map(fn (Supplier $supplier): array => [
                'encrypted_id' => $supplier->encrypted_id,
                'code' => $supplier->code,
                'name' => $supplier->name,
                'currency' => $supplier->currency,
            ])->values(),
            'warehouses' => $options['warehouses']->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])->values(),
            'abilities' => [
                'create' => $request->user()->can('purchase_orders.create'),
                'update' => $request->user()->can('purchase_orders.update'),
            ],
        ]);
    }

    public function products(Request $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $data = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']]);
        $products = $service->searchProducts(trim($data['search']));

        return response()->json(['data' => $products->map(fn ($product): array => [
            'encrypted_id' => $product->encrypted_id,
            'code' => $product->code,
            'reference' => $product->reference,
            'name' => $product->name,
            'units' => $product->productUnits->map(fn ($unit): array => [
                'encrypted_id' => $unit->encrypted_id,
                'name' => $unit->name ?: $unit->unit?->name,
                'symbol' => $unit->unit?->symbol,
                'code' => $unit->code,
                'conversion_factor' => $unit->conversion_factor,
                'purchase_price' => $unit->price?->purchase_price,
                'is_default' => $unit->is_default,
            ])->values(),
        ])->values()]);
    }

    public function details(Request $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $purchaseOrder = $service->purchaseOrder($data['encrypted_id']);

        return response()->json(['purchase_order' => $this->purchaseOrderPayload($purchaseOrder, true)]);
    }

    public function store(PurchaseOrderRequest $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $purchaseOrder = $service->create($request->validated(), $request->user());

        return response()->json([
            'purchase_order' => $this->purchaseOrderPayload($purchaseOrder, true),
            'message' => 'Bon de commande créé.',
        ], 201);
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $purchaseOrder = $service->update($data['encrypted_id'], $data);

        return response()->json([
            'purchase_order' => $this->purchaseOrderPayload($purchaseOrder, true),
            'message' => 'Bon de commande mis à jour.',
        ]);
    }

    public function validateOrder(PurchaseOrderActionRequest $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $purchaseOrder = $service->validateOrder($request->validated('encrypted_id'), $request->user());

        return response()->json([
            'purchase_order' => $this->purchaseOrderPayload($purchaseOrder, true),
            'message' => 'Bon de commande validé.',
        ]);
    }

    public function cancel(PurchaseOrderActionRequest $request, PurchaseOrderManagementService $service): JsonResponse
    {
        $purchaseOrder = $service->cancelOrder($request->validated('encrypted_id'));

        return response()->json([
            'purchase_order' => $this->purchaseOrderPayload($purchaseOrder, true),
            'message' => 'Bon de commande annulé.',
        ]);
    }

    /** @return array<string, mixed> */
    private function purchaseOrderPayload(PurchaseOrder $purchaseOrder, bool $includeItems = false): array
    {
        $payload = [
            'encrypted_id' => $purchaseOrder->encrypted_id,
            'reference' => $purchaseOrder->reference,
            'supplier' => $purchaseOrder->supplier === null ? null : [
                'encrypted_id' => $purchaseOrder->supplier->encrypted_id,
                'code' => $purchaseOrder->supplier->code,
                'name' => $purchaseOrder->supplier->name,
            ],
            'warehouse' => $purchaseOrder->warehouse === null ? null : [
                'encrypted_id' => $purchaseOrder->warehouse->encrypted_id,
                'code' => $purchaseOrder->warehouse->code,
                'name' => $purchaseOrder->warehouse->name,
            ],
            'external_reference' => $purchaseOrder->external_reference,
            'order_date' => $purchaseOrder->order_date?->toDateString(),
            'status' => $purchaseOrder->status->value,
            'status_label' => $purchaseOrder->status->label(),
            'currency' => $purchaseOrder->currency,
            'document_total' => $purchaseOrder->document_total,
            'items_count' => $purchaseOrder->items_count ?? $purchaseOrder->items->count(),
            'goods_receipts_count' => $purchaseOrder->goods_receipts_count ?? null,
            'supplier_invoices_count' => $purchaseOrder->supplier_invoices_count ?? null,
            'notes' => $purchaseOrder->notes,
            'created_by' => $purchaseOrder->createdBy?->name,
            'validated_by' => $purchaseOrder->validatedBy?->name,
            'validated_at' => $purchaseOrder->validated_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $purchaseOrder->items->map(fn (PurchaseOrderItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'line_type' => $item->line_type,
                'product_encrypted_id' => $item->product?->encrypted_id,
                'product_unit_encrypted_id' => $item->productUnit?->encrypted_id,
                'product_name' => $item->product_name,
                'item_reference' => $item->item_reference,
                'description' => $item->description,
                'document_unit' => $item->document_unit,
                'conversion_factor' => $item->conversion_factor,
                'base_quantity' => $item->base_quantity,
                'document_quantity' => $item->document_quantity,
                'document_unit_cost' => $item->document_unit_cost,
                'document_amount' => $item->document_amount,
                'notes' => $item->notes,
            ])->values();
        }

        return $payload;
    }
}
