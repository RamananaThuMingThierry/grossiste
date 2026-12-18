<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierInvoiceManagement\SupplierInvoiceActionRequest;
use App\Http\Requests\SupplierInvoiceManagement\SupplierInvoiceIndexRequest;
use App\Http\Requests\SupplierInvoiceManagement\SupplierInvoiceRequest;
use App\Models\CompanySetting;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Services\SupplierInvoiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierInvoiceManagementController extends Controller
{
    public function index(SupplierInvoiceIndexRequest $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        if (isset($filters['supplier_encrypted_id'])) {
            $filters['supplier_id'] = $service->supplierId($filters['supplier_encrypted_id']);
        }

        $invoices = $service->invoices($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($invoices->items())->map(fn (SupplierInvoice $invoice): array => $this->invoicePayload($invoice, false))->values(),
            'meta' => ['current_page' => $invoices->currentPage(), 'last_page' => $invoices->lastPage(), 'total' => $invoices->total()],
            'abilities' => [
                'create' => $actor->can('supplier_invoices.create'),
                'update' => $actor->can('supplier_invoices.update'),
                'validate' => $actor->can('supplier_invoices.validate'),
                'cancel' => $actor->can('supplier_invoices.cancel'),
            ],
        ]);
    }

    public function options(SupplierInvoiceManagementService $service): JsonResponse
    {
        return response()->json($service->options());
    }

    public function purchaseOrderItems(Request $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validate(['purchase_order_encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['data' => $service->productItemsForPurchaseOrder($data['purchase_order_encrypted_id'])]);
    }

    public function details(Request $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['supplier_invoice' => $this->invoicePayload($service->invoice($data['encrypted_id']))]);
    }

    public function downloadPdf(Request $request, SupplierInvoiceManagementService $service): View
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $company = CompanySetting::query()->first();
        $logo = $company?->logo;

        return view('pdf.supplier-invoice', [
            'invoice' => $service->invoice($data['encrypted_id']),
            'company' => $company,
            'companyLogoUrl' => $logo === null || $logo === ''
                ? null
                : (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://') ? $logo : asset(ltrim($logo, '/'))),
        ]);
    }

    public function store(SupplierInvoiceRequest $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $invoice = $service->create($request->validated(), $request->user());

        return response()->json([
            'supplier_invoice' => $this->invoicePayload($invoice),
            'message' => 'Facture fournisseur enregistrée en brouillon.',
        ], 201);
    }

    public function update(SupplierInvoiceRequest $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $invoice = $service->update($data['encrypted_id'], $data);

        return response()->json(['supplier_invoice' => $this->invoicePayload($invoice), 'message' => 'Facture fournisseur mise à jour.']);
    }

    public function validateInvoice(SupplierInvoiceActionRequest $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $invoice = $service->validateInvoice($request->validated('encrypted_id'), $request->user());

        return response()->json(['supplier_invoice' => $this->invoicePayload($invoice), 'message' => 'Facture fournisseur validée.']);
    }

    public function cancel(SupplierInvoiceActionRequest $request, SupplierInvoiceManagementService $service): JsonResponse
    {
        $invoice = $service->cancel($request->validated('encrypted_id'));

        return response()->json(['supplier_invoice' => $this->invoicePayload($invoice), 'message' => 'Brouillon de facture annulé.']);
    }

    /** @return array<string, mixed> */
    private function invoicePayload(SupplierInvoice $invoice, bool $includeItems = true): array
    {
        $payload = [
            'encrypted_id' => $invoice->encrypted_id,
            'reference' => $invoice->reference,
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'currency' => $invoice->currency,
            'subtotal' => $invoice->subtotal,
            'discount_amount' => $invoice->discount_amount,
            'tax_amount' => $invoice->tax_amount,
            'total_amount' => $invoice->total_amount,
            'status' => $invoice->status->value,
            'status_label' => $invoice->status->label(),
            'items_count' => $invoice->items_count ?? $invoice->items->count(),
            'notes' => $invoice->notes,
            'supplier' => $invoice->supplier === null ? null : [
                'encrypted_id' => $invoice->supplier->encrypted_id,
                'code' => $invoice->supplier->code,
                'name' => $invoice->supplier->name,
            ],
            'purchase_order' => $invoice->purchaseOrder === null ? null : [
                'encrypted_id' => $invoice->purchaseOrder->encrypted_id,
                'reference' => $invoice->purchaseOrder->reference,
            ],
            'created_by' => $invoice->createdBy?->name,
            'validated_by' => $invoice->validatedBy?->name,
            'validated_at' => $invoice->validated_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $invoice->items->map(fn (SupplierInvoiceItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'purchase_order_item_encrypted_id' => $item->purchaseOrderItem === null ? null : $item->purchaseOrderItem->encrypted_id,
                'product_name' => $item->product?->name ?? $item->purchaseOrderItem?->product_name,
                'description' => $item->description,
                'accounting_reference' => $item->accounting_reference,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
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
