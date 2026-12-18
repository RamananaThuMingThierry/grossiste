<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierReturnManagement\SupplierReturnActionRequest;
use App\Http\Requests\SupplierReturnManagement\SupplierReturnIndexRequest;
use App\Http\Requests\SupplierReturnManagement\SupplierReturnRequest;
use App\Models\CompanySetting;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Services\SupplierReturnManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierReturnManagementController extends Controller
{
    public function index(SupplierReturnIndexRequest $request, SupplierReturnManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $returns = $service->returns($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($returns->items())->map(fn (SupplierReturn $supplierReturn): array => $this->returnPayload($supplierReturn, false))->values(),
            'meta' => ['current_page' => $returns->currentPage(), 'last_page' => $returns->lastPage(), 'total' => $returns->total()],
            'abilities' => [
                'create' => $actor->can('supplier_returns.create'),
                'update' => $actor->can('supplier_returns.update'),
                'verify' => $actor->can('supplier_returns.verify'),
                'cancel' => $actor->can('supplier_returns.cancel'),
            ],
        ]);
    }

    public function options(SupplierReturnManagementService $service): JsonResponse
    {
        return response()->json(['goods_receipts' => $service->options()]);
    }

    public function details(Request $request, SupplierReturnManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['supplier_return' => $this->returnPayload($service->supplierReturn($data['encrypted_id']))]);
    }

    public function downloadPdf(Request $request, SupplierReturnManagementService $service): View
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $company = CompanySetting::query()->first();
        $logo = $company?->logo;

        return view('pdf.supplier-return', [
            'supplierReturn' => $service->supplierReturn($data['encrypted_id']),
            'company' => $company,
            'companyLogoUrl' => $logo === null || $logo === ''
                ? null
                : (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://') ? $logo : asset(ltrim($logo, '/'))),
        ]);
    }

    public function store(SupplierReturnRequest $request, SupplierReturnManagementService $service): JsonResponse
    {
        $supplierReturn = $service->create($request->validated(), $request->user());

        return response()->json([
            'supplier_return' => $this->returnPayload($supplierReturn),
            'message' => 'Retour fournisseur enregistré en brouillon.',
        ], 201);
    }

    public function update(SupplierReturnRequest $request, SupplierReturnManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $supplierReturn = $service->update($data['encrypted_id'], $data);

        return response()->json([
            'supplier_return' => $this->returnPayload($supplierReturn),
            'message' => 'Retour fournisseur mis à jour.',
        ]);
    }

    public function verify(SupplierReturnActionRequest $request, SupplierReturnManagementService $service): JsonResponse
    {
        $supplierReturn = $service->verify($request->validated('encrypted_id'), $request->user());

        return response()->json([
            'supplier_return' => $this->returnPayload($supplierReturn),
            'message' => 'Retour vérifié et stock décrémenté.',
        ]);
    }

    public function cancel(SupplierReturnActionRequest $request, SupplierReturnManagementService $service): JsonResponse
    {
        $supplierReturn = $service->cancel($request->validated('encrypted_id'));

        return response()->json([
            'supplier_return' => $this->returnPayload($supplierReturn),
            'message' => 'Brouillon de retour annulé.',
        ]);
    }

    /** @return array<string, mixed> */
    private function returnPayload(SupplierReturn $supplierReturn, bool $includeItems = true): array
    {
        $payload = [
            'encrypted_id' => $supplierReturn->encrypted_id,
            'reference' => $supplierReturn->reference,
            'return_date' => $supplierReturn->return_date?->toDateString(),
            'status' => $supplierReturn->status->value,
            'status_label' => $supplierReturn->status->label(),
            'reason' => $supplierReturn->reason,
            'notes' => $supplierReturn->notes,
            'items_count' => $supplierReturn->items_count ?? $supplierReturn->items->count(),
            'total_amount' => number_format((float) ($supplierReturn->items_sum_total_amount ?? $supplierReturn->items->sum('total_amount')), 2, '.', ''),
            'currency' => $supplierReturn->goodsReceipt?->purchaseOrder?->currency,
            'supplier' => $supplierReturn->supplier === null ? null : [
                'encrypted_id' => $supplierReturn->supplier->encrypted_id,
                'code' => $supplierReturn->supplier->code,
                'name' => $supplierReturn->supplier->name,
            ],
            'goods_receipt' => $supplierReturn->goodsReceipt === null ? null : [
                'encrypted_id' => $supplierReturn->goodsReceipt->encrypted_id,
                'reference' => $supplierReturn->goodsReceipt->reference,
            ],
            'warehouse' => $supplierReturn->warehouse === null ? null : [
                'encrypted_id' => $supplierReturn->warehouse->encrypted_id,
                'code' => $supplierReturn->warehouse->code,
                'name' => $supplierReturn->warehouse->name,
            ],
            'created_by' => $supplierReturn->createdBy?->name,
            'verified_by' => $supplierReturn->verifiedBy?->name,
            'verified_at' => $supplierReturn->verified_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $supplierReturn->items->map(fn (SupplierReturnItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'goods_receipt_item_encrypted_id' => $item->goodsReceiptItem?->encrypted_id,
                'product_name' => $item->product_name ?? $item->product?->name ?? $item->description,
                'item_reference' => $item->item_reference,
                'description' => $item->description,
                'document_unit' => $item->document_unit,
                'document_quantity' => $item->document_quantity,
                'base_quantity' => $item->base_quantity,
                'unit_cost' => $item->unit_cost,
                'total_amount' => $item->total_amount,
                'reason' => $item->reason,
                'notes' => $item->notes,
            ])->values();
        }

        return $payload;
    }
}
