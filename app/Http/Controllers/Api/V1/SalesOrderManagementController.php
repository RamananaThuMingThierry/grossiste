<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesOrderManagement\SalesOrderActionRequest;
use App\Http\Requests\SalesOrderManagement\SalesOrderIndexRequest;
use App\Http\Requests\SalesOrderManagement\SalesOrderProductSearchRequest;
use App\Http\Requests\SalesOrderManagement\SalesOrderRequest;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Warehouse;
use App\Services\SalesOrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesOrderManagementController extends Controller
{
    public function products(SalesOrderProductSearchRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $products = $service->searchProducts(trim($request->validated('search')));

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
                'price' => $unit->price?->reference_price,
                'is_default' => $unit->is_default,
            ])->values(),
        ])->values()]);
    }

    public function index(SalesOrderIndexRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $orders = $service->salesOrders($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($orders->items())->map(fn (SalesOrder $order): array => $this->payload($order))->values(),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
            'abilities' => [
                'create' => $actor->can('sales_orders.create'),
                'update' => $actor->can('sales_orders.update'),
                'validate' => $actor->can('sales_orders.validate'),
                'cancel' => $actor->can('sales_orders.cancel'),
            ],
        ]);
    }

    public function options(Request $request, SalesOrderManagementService $service): JsonResponse
    {
        $options = $service->options();

        return response()->json([
            'customers' => $options['customers']->map(fn (Customer $customer): array => [
                'encrypted_id' => $customer->encrypted_id,
                'code' => $customer->code,
                'name' => $customer->name,
                'currency' => $customer->currency,
            ])->values(),
            'warehouses' => $options['warehouses']->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])->values(),
            'abilities' => ['create' => $request->user()->can('sales_orders.create'), 'update' => $request->user()->can('sales_orders.update')],
        ]);
    }

    public function details(Request $request, SalesOrderManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['sales_order' => $this->payload($service->salesOrder($data['encrypted_id']), true)]);
    }

    public function store(SalesOrderRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $order = $service->create($request->validated(), $request->user());

        return response()->json(['sales_order' => $this->payload($order, true), 'message' => 'Commande client créée.'], 201);
    }

    public function update(SalesOrderRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $order = $service->update($data['encrypted_id'], $data);

        return response()->json(['sales_order' => $this->payload($order, true), 'message' => 'Commande client mise à jour.']);
    }

    public function validateOrder(SalesOrderActionRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $order = $service->validateOrder($request->validated('encrypted_id'), $request->user());

        return response()->json(['sales_order' => $this->payload($order), 'message' => 'Commande client validée.']);
    }

    public function cancel(SalesOrderActionRequest $request, SalesOrderManagementService $service): JsonResponse
    {
        $order = $service->cancelOrder($request->validated('encrypted_id'), $request->user(), $request->validated('cancellation_reason'));

        return response()->json(['sales_order' => $this->payload($order), 'message' => 'Commande client annulée.']);
    }

    /** @return array<string, mixed> */
    private function payload(SalesOrder $order, bool $includeItems = false): array
    {
        $payload = [
            'encrypted_id' => $order->encrypted_id,
            'reference' => $order->reference,
            'customer' => $order->customer === null ? null : ['encrypted_id' => $order->customer->encrypted_id, 'code' => $order->customer->code, 'name' => $order->customer->name],
            'warehouse' => $order->warehouse === null ? null : ['encrypted_id' => $order->warehouse->encrypted_id, 'code' => $order->warehouse->code, 'name' => $order->warehouse->name],
            'external_reference' => $order->external_reference,
            'order_date' => $order->order_date?->toDateString(),
            'expected_delivery_date' => $order->expected_delivery_date?->toDateString(),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'currency' => $order->currency,
            'subtotal' => $order->subtotal,
            'discount_amount' => $order->discount_amount,
            'tax_amount' => $order->tax_amount,
            'shipping_amount' => $order->shipping_amount,
            'total_amount' => $order->total_amount,
            'items_count' => $order->items_count ?? $order->items->count(),
            'notes' => $order->notes,
            'created_by' => $order->createdBy?->name,
            'validated_by' => $order->validatedBy?->name,
            'validated_at' => $order->validated_at?->toIso8601String(),
            'cancelled_by' => $order->cancelledBy?->name,
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $order->cancellation_reason,
        ];

        if ($includeItems) {
            $payload['items'] = $order->items->map(fn (SalesOrderItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'line_type' => $item->line_type,
                'product_encrypted_id' => $item->product?->encrypted_id,
                'product_unit_encrypted_id' => $item->productUnit?->encrypted_id,
                'conversion_factor' => $item->conversion_factor,
                'base_quantity' => $item->base_quantity,
                'item_reference' => $item->item_reference,
                'product_name' => $item->product_name,
                'catalogue_product' => $item->product === null ? null : [
                    'encrypted_id' => $item->product->encrypted_id,
                    'code' => $item->product->code,
                    'reference' => $item->product->reference,
                    'name' => $item->product->name,
                    'units' => $item->product->productUnits->map(fn ($unit): array => [
                        'encrypted_id' => $unit->encrypted_id,
                        'name' => $unit->name ?: $unit->unit?->name,
                        'symbol' => $unit->unit?->symbol,
                        'code' => $unit->code,
                        'conversion_factor' => $unit->conversion_factor,
                        'price' => $unit->price?->reference_price,
                        'is_default' => $unit->is_default,
                    ])->values(),
                ],
                'description' => $item->description,
                'document_unit' => $item->document_unit,
                'document_quantity' => $item->document_quantity,
                'document_unit_price' => $item->document_unit_price,
                'subtotal' => $item->subtotal,
                'discount_amount' => $item->discount_amount,
                'tax_rate' => $item->tax_rate,
                'tax_amount' => $item->tax_amount,
                'total_amount' => $item->total_amount,
                'notes' => $item->notes,
            ])->values();
        }

        return $payload;
    }
}
