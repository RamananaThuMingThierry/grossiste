<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryNoteManagement\DeliveryNoteActionRequest;
use App\Http\Requests\DeliveryNoteManagement\DeliveryNoteIndexRequest;
use App\Http\Requests\DeliveryNoteManagement\DeliveryNoteProductSearchRequest;
use App\Http\Requests\DeliveryNoteManagement\DeliveryNoteRequest;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\ProductUnit;
use App\Models\Warehouse;
use App\Services\DeliveryNoteManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryNoteManagementController extends Controller
{
    public function index(DeliveryNoteIndexRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $deliveryNotes = $service->deliveryNotes($filters, (int) ($filters['per_page'] ?? 25));
        $actor = $request->user();

        return response()->json([
            'data' => collect($deliveryNotes->items())->map(fn (DeliveryNote $deliveryNote): array => $this->payload($deliveryNote))->values(),
            'meta' => [
                'current_page' => $deliveryNotes->currentPage(),
                'last_page' => $deliveryNotes->lastPage(),
                'total' => $deliveryNotes->total(),
            ],
            'abilities' => [
                'create' => $actor->can('delivery_notes.create'),
                'update' => $actor->can('delivery_notes.update'),
                'validate' => $actor->can('delivery_notes.validate'),
                'cancel' => $actor->can('delivery_notes.cancel'),
            ],
        ]);
    }

    public function options(Request $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $options = $service->options();

        return response()->json([
            'customers' => $options['customers']->map(fn (Customer $customer): array => [
                'encrypted_id' => $customer->encrypted_id,
                'code' => $customer->code,
                'name' => $customer->name,
            ])->values(),
            'warehouses' => $options['warehouses']->map(fn (Warehouse $warehouse): array => [
                'encrypted_id' => $warehouse->encrypted_id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
            ])->values(),
            'abilities' => [
                'create' => $request->user()->can('delivery_notes.create'),
                'update' => $request->user()->can('delivery_notes.update'),
            ],
        ]);
    }

    public function products(DeliveryNoteProductSearchRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $products = $service->searchProducts(trim($request->validated('search')));

        return response()->json(['data' => $products->map(fn ($product): array => [
            'encrypted_id' => $product->encrypted_id,
            'code' => $product->code,
            'reference' => $product->reference,
            'name' => $product->name,
            'units' => $product->productUnits->map(fn (ProductUnit $unit): array => [
                'encrypted_id' => $unit->encrypted_id,
                'name' => $unit->name ?: $unit->unit?->name,
                'symbol' => $unit->unit?->symbol,
                'code' => $unit->code,
                'conversion_factor' => $unit->conversion_factor,
                'is_default' => $unit->is_default,
            ])->values(),
        ])->values()]);
    }

    public function details(Request $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['delivery_note' => $this->payload($service->deliveryNote($data['encrypted_id']), true)]);
    }

    public function store(DeliveryNoteRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $deliveryNote = $service->create($request->validated(), $request->user());

        return response()->json([
            'delivery_note' => $this->payload($deliveryNote, true),
            'message' => 'Bon de livraison créé.',
        ], 201);
    }

    public function update(DeliveryNoteRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $deliveryNote = $service->update($data['encrypted_id'], $data);

        return response()->json([
            'delivery_note' => $this->payload($deliveryNote, true),
            'message' => 'Bon de livraison mis à jour.',
        ]);
    }

    public function validateNote(DeliveryNoteActionRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $deliveryNote = $service->validateDeliveryNote($request->validated('encrypted_id'), $request->user());

        return response()->json([
            'delivery_note' => $this->payload($deliveryNote, true),
            'message' => 'Bon de livraison validé.',
        ]);
    }

    public function cancel(DeliveryNoteActionRequest $request, DeliveryNoteManagementService $service): JsonResponse
    {
        $deliveryNote = $service->cancel($request->validated('encrypted_id'));

        return response()->json([
            'delivery_note' => $this->payload($deliveryNote, true),
            'message' => 'Bon de livraison annulé.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(DeliveryNote $deliveryNote, bool $includeItems = false): array
    {
        $payload = [
            'encrypted_id' => $deliveryNote->encrypted_id,
            'reference' => $deliveryNote->reference,
            'customer' => $deliveryNote->customer === null ? null : [
                'encrypted_id' => $deliveryNote->customer->encrypted_id,
                'code' => $deliveryNote->customer->code,
                'name' => $deliveryNote->customer->name,
            ],
            'warehouse' => $deliveryNote->warehouse === null ? null : [
                'encrypted_id' => $deliveryNote->warehouse->encrypted_id,
                'code' => $deliveryNote->warehouse->code,
                'name' => $deliveryNote->warehouse->name,
            ],
            'delivery_date' => $deliveryNote->delivery_date?->toDateString(),
            'status' => $deliveryNote->status->value,
            'status_label' => $deliveryNote->status->label(),
            'delivery_address' => $deliveryNote->delivery_address,
            'recipient_name' => $deliveryNote->recipient_name,
            'external_reference' => $deliveryNote->external_reference,
            'observations' => $deliveryNote->observations,
            'items_count' => $deliveryNote->items_count ?? $deliveryNote->items->count(),
            'created_by' => $deliveryNote->createdBy?->name,
            'validated_by' => $deliveryNote->validatedBy?->name,
            'validated_at' => $deliveryNote->validated_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $deliveryNote->items->map(fn (DeliveryNoteItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'line_type' => $item->line_type,
                'product_encrypted_id' => $item->product?->encrypted_id,
                'product_unit_encrypted_id' => $item->productUnit?->encrypted_id,
                'conversion_factor' => $item->conversion_factor,
                'base_quantity' => $item->base_quantity,
                'item_reference' => $item->item_reference,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'document_unit' => $item->document_unit,
                'document_quantity' => $item->document_quantity,
                'observations' => $item->observations,
                'catalogue_product' => $item->product === null ? null : [
                    'encrypted_id' => $item->product->encrypted_id,
                    'code' => $item->product->code,
                    'reference' => $item->product->reference,
                    'name' => $item->product->name,
                    'units' => $item->product->productUnits->map(fn (ProductUnit $unit): array => [
                        'encrypted_id' => $unit->encrypted_id,
                        'name' => $unit->name ?: $unit->unit?->name,
                        'symbol' => $unit->unit?->symbol,
                        'code' => $unit->code,
                        'conversion_factor' => $unit->conversion_factor,
                        'is_default' => $unit->is_default,
                    ])->values(),
                ],
            ])->values();
        }

        return $payload;
    }
}
