<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerInvoiceManagement\CustomerInvoiceActionRequest;
use App\Http\Requests\CustomerInvoiceManagement\CustomerInvoiceIndexRequest;
use App\Http\Requests\CustomerInvoiceManagement\CustomerInvoiceRequest;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceItem;
use App\Services\CustomerInvoiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class CustomerInvoiceManagementController extends Controller
{
    public function index(CustomerInvoiceIndexRequest $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $rows = $service->invoices($request->validated(), (int) $request->validated('per_page', 10));

        return response()->json(['data' => collect($rows->items())->map(fn (CustomerInvoice $invoice): array => $this->payload($invoice, false)), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()], 'abilities' => ['create' => $request->user()->can('customer_invoices.create'), 'update' => $request->user()->can('customer_invoices.update'), 'validate' => $request->user()->can('customer_invoices.validate'), 'cancel' => $request->user()->can('customer_invoices.cancel')]]);
    }

    public function options(CustomerInvoiceManagementService $service): JsonResponse
    {
        return response()->json($service->options());
    }

    public function products(Request $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']]);

        return response()->json(['data' => $service->products($data['search'])]);
    }

    public function salesOrderItems(Request $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validate(['sales_order_encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['data' => $service->salesOrderItems($data['sales_order_encrypted_id'])]);
    }

    public function details(Request $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['customer_invoice' => $this->payload($service->invoice($data['encrypted_id']))]);
    }

    public function store(CustomerInvoiceRequest $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $invoice = $service->create($request->validated(), $request->user());

        return response()->json(['customer_invoice' => $this->payload($invoice), 'message' => 'Facture client enregistrée en brouillon.'], 201);
    }

    public function update(CustomerInvoiceRequest $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $invoice = $service->update($data['encrypted_id'], $data);

        return response()->json(['customer_invoice' => $this->payload($invoice), 'message' => 'Facture client mise à jour.']);
    }

    public function validateInvoice(CustomerInvoiceActionRequest $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        return response()->json(['customer_invoice' => $this->payload($service->validateInvoice($request->validated('encrypted_id'), $request->user())), 'message' => 'Facture client validée.']);
    }

    public function cancel(CustomerInvoiceActionRequest $request, CustomerInvoiceManagementService $service): JsonResponse
    {
        return response()->json(['customer_invoice' => $this->payload($service->cancel($request->validated('encrypted_id'))), 'message' => 'Brouillon de facture annulé.']);
    }

    private function payload(CustomerInvoice $invoice, bool $includeItems = true): array
    {
        $payload = ['encrypted_id' => $invoice->encrypted_id, 'reference' => $invoice->reference, 'invoice_number' => $invoice->invoice_number, 'invoice_date' => $invoice->invoice_date?->toDateString(), 'due_date' => $invoice->due_date?->toDateString(), 'customer_name' => $invoice->customer_name, 'customer_nif' => $invoice->customer_nif, 'customer_stat' => $invoice->customer_stat, 'billing_address' => $invoice->billing_address, 'currency' => $invoice->currency, 'subtotal' => $invoice->subtotal, 'discount_amount' => $invoice->discount_amount, 'tax_amount' => $invoice->tax_amount, 'shipping_amount' => $invoice->shipping_amount, 'total_amount' => $invoice->total_amount, 'status' => $invoice->status->value, 'status_label' => $invoice->status->label(), 'items_count' => $invoice->items_count ?? $invoice->items->count(), 'notes' => $invoice->notes, 'created_by' => $invoice->createdBy?->name, 'validated_by' => $invoice->validatedBy?->name, 'customer' => $invoice->customer === null ? null : ['encrypted_id' => $invoice->customer->encrypted_id, 'code' => $invoice->customer->code, 'name' => $invoice->customer->name], 'sales_order' => $invoice->salesOrder === null ? null : ['encrypted_id' => $invoice->salesOrder->encrypted_id, 'reference' => $invoice->salesOrder->reference]];
        if ($includeItems) {
            $payload['items'] = $invoice->items->map(fn (CustomerInvoiceItem $item): array => ['product_encrypted_id' => $item->product === null ? null : $item->product->encrypted_id, 'product_unit_encrypted_id' => $item->productUnit === null ? null : $item->productUnit->encrypted_id, 'sales_order_item_encrypted_id' => $item->sales_order_item_id === null ? null : Crypt::encryptString((string) $item->sales_order_item_id), 'product_name' => $item->product_name, 'item_reference' => $item->item_reference, 'description' => $item->description, 'document_unit' => $item->document_unit, 'conversion_factor' => $item->conversion_factor, 'product_units' => $item->product === null ? [] : $item->product->productUnits()->where('is_active', true)->with(['unit', 'price'])->get()->map(fn ($unit): array => ['encrypted_id' => Crypt::encryptString((string) $unit->id), 'name' => $unit->unit?->name ?? $unit->name, 'conversion_factor' => $unit->conversion_factor, 'price' => $unit->price?->reference_price ?? 0]), 'quantity' => $item->document_quantity, 'unit_price' => $item->document_unit_price, 'discount_amount' => $item->discount_amount, 'tax_rate' => $item->tax_rate, 'tax_amount' => $item->tax_amount, 'total_amount' => $item->total_amount, 'notes' => $item->notes])->values();
        }

        return $payload;
    }
}
