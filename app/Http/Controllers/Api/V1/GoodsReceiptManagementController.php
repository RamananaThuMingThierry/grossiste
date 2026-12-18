<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GoodsReceiptManagement\GoodsReceiptActionRequest;
use App\Http\Requests\GoodsReceiptManagement\GoodsReceiptIndexRequest;
use App\Http\Requests\GoodsReceiptManagement\GoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Services\GoodsReceiptManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoodsReceiptManagementController extends Controller
{
    public function index(GoodsReceiptIndexRequest $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $receipts = $service->goodsReceipts($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($receipts->items())
                ->map(fn (GoodsReceipt $receipt): array => $this->goodsReceiptPayload($receipt, false))
                ->values(),
            'meta' => [
                'current_page' => $receipts->currentPage(),
                'last_page' => $receipts->lastPage(),
                'total' => $receipts->total(),
            ],
            'abilities' => [
                'create' => $actor->can('goods_receipts.create'),
                'update' => $actor->can('goods_receipts.update'),
                'verify' => $actor->can('goods_receipts.verify'),
                'cancel' => $actor->can('goods_receipts.cancel'),
            ],
        ]);
    }

    public function purchaseOrders(Request $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return response()->json(['data' => $service->availablePurchaseOrders(trim($data['search'] ?? ''))]);
    }

    public function details(Request $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['goods_receipt' => $this->goodsReceiptPayload($service->goodsReceipt($data['encrypted_id']))]);
    }

    public function store(GoodsReceiptRequest $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $receipt = $service->create($request->validated(), $request->user());

        return response()->json([
            'goods_receipt' => $this->goodsReceiptPayload($receipt),
            'message' => 'Réception enregistrée en brouillon.',
        ], 201);
    }

    public function update(GoodsReceiptRequest $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $receipt = $service->update($data['encrypted_id'], $data);

        return response()->json([
            'goods_receipt' => $this->goodsReceiptPayload($receipt),
            'message' => 'Réception mise à jour.',
        ]);
    }

    public function verify(GoodsReceiptActionRequest $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $receipt = $service->verify($request->validated('encrypted_id'), $request->user());

        return response()->json([
            'goods_receipt' => $this->goodsReceiptPayload($receipt),
            'message' => 'Réception vérifiée et stock mis à jour.',
        ]);
    }

    public function cancel(GoodsReceiptActionRequest $request, GoodsReceiptManagementService $service): JsonResponse
    {
        $receipt = $service->cancel($request->validated('encrypted_id'));

        return response()->json([
            'goods_receipt' => $this->goodsReceiptPayload($receipt),
            'message' => 'Brouillon de réception annulé.',
        ]);
    }

    /** @return array<string, mixed> */
    private function goodsReceiptPayload(GoodsReceipt $receipt, bool $includeItems = true): array
    {
        $payload = [
            'encrypted_id' => $receipt->encrypted_id,
            'reference' => $receipt->reference,
            'purchase_order' => $receipt->purchaseOrder === null ? null : [
                'encrypted_id' => $receipt->purchaseOrder->encrypted_id,
                'reference' => $receipt->purchaseOrder->reference,
            ],
            'supplier' => $receipt->supplier === null ? null : [
                'encrypted_id' => $receipt->supplier->encrypted_id,
                'code' => $receipt->supplier->code,
                'name' => $receipt->supplier->name,
            ],
            'warehouse' => $receipt->warehouse === null ? null : [
                'encrypted_id' => $receipt->warehouse->encrypted_id,
                'code' => $receipt->warehouse->code,
                'name' => $receipt->warehouse->name,
            ],
            'delivery_note_reference' => $receipt->delivery_note_reference,
            'receipt_date' => $receipt->receipt_date?->toDateString(),
            'status' => $receipt->status->value,
            'status_label' => $receipt->status->label(),
            'items_count' => $receipt->items_count ?? $receipt->items->count(),
            'observations' => $receipt->observations,
            'recorded_by' => $receipt->recordedBy?->name,
            'verified_by' => $receipt->verifiedBy?->name,
            'verified_at' => $receipt->verified_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $receipt->items->map(fn (GoodsReceiptItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'purchase_order_item_encrypted_id' => $item->purchaseOrderItem?->encrypted_id,
                'product_name' => $item->product_name,
                'item_reference' => $item->item_reference,
                'description' => $item->description,
                'document_unit' => $item->document_unit,
                'conversion_factor' => $item->conversion_factor,
                'ordered_quantity' => $item->ordered_quantity,
                'document_quantity' => $item->document_quantity,
                'observed_quantity' => $item->observed_quantity,
                'damaged_quantity' => $item->damaged_quantity,
                'base_quantity' => $item->base_quantity,
                'damaged_base_quantity' => $item->damaged_base_quantity,
                'unit_cost' => $item->unit_cost,
                'observations' => $item->observations,
            ])->values();
        }

        return $payload;
    }
}
