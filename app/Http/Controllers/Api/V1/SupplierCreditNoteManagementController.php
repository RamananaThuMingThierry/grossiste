<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierCreditNoteManagement\SupplierCreditNoteActionRequest;
use App\Http\Requests\SupplierCreditNoteManagement\SupplierCreditNoteIndexRequest;
use App\Http\Requests\SupplierCreditNoteManagement\SupplierCreditNoteRequest;
use App\Models\SupplierCreditNote;
use App\Models\SupplierCreditNoteItem;
use App\Services\SupplierCreditNoteManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierCreditNoteManagementController extends Controller
{
    public function index(SupplierCreditNoteIndexRequest $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $creditNotes = $service->creditNotes($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($creditNotes->items())->map(fn (SupplierCreditNote $creditNote): array => $this->creditNotePayload($creditNote, false))->values(),
            'meta' => ['current_page' => $creditNotes->currentPage(), 'last_page' => $creditNotes->lastPage(), 'total' => $creditNotes->total()],
            'abilities' => [
                'create' => $actor->can('supplier_credit_notes.create'),
                'update' => $actor->can('supplier_credit_notes.update'),
                'validate' => $actor->can('supplier_credit_notes.validate'),
                'cancel' => $actor->can('supplier_credit_notes.cancel'),
            ],
        ]);
    }

    public function options(SupplierCreditNoteManagementService $service): JsonResponse
    {
        return response()->json($service->options());
    }

    public function details(Request $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['supplier_credit_note' => $this->creditNotePayload($service->creditNote($data['encrypted_id']))]);
    }

    public function store(SupplierCreditNoteRequest $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $creditNote = $service->create($request->validated(), $request->user());

        return response()->json([
            'supplier_credit_note' => $this->creditNotePayload($creditNote),
            'message' => 'Avoir fournisseur enregistré en brouillon.',
        ], 201);
    }

    public function update(SupplierCreditNoteRequest $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $creditNote = $service->update($data['encrypted_id'], $data);

        return response()->json(['supplier_credit_note' => $this->creditNotePayload($creditNote), 'message' => 'Avoir fournisseur mis à jour.']);
    }

    public function validateCreditNote(SupplierCreditNoteActionRequest $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $creditNote = $service->validateCreditNote($request->validated('encrypted_id'), $request->user());

        return response()->json(['supplier_credit_note' => $this->creditNotePayload($creditNote), 'message' => 'Avoir fournisseur validé.']);
    }

    public function cancel(SupplierCreditNoteActionRequest $request, SupplierCreditNoteManagementService $service): JsonResponse
    {
        $creditNote = $service->cancel($request->validated('encrypted_id'));

        return response()->json(['supplier_credit_note' => $this->creditNotePayload($creditNote), 'message' => 'Brouillon d’avoir annulé.']);
    }

    /** @return array<string, mixed> */
    private function creditNotePayload(SupplierCreditNote $creditNote, bool $includeItems = true): array
    {
        $payload = [
            'encrypted_id' => $creditNote->encrypted_id,
            'reference' => $creditNote->reference,
            'credit_note_number' => $creditNote->credit_note_number,
            'credit_note_date' => $creditNote->credit_note_date?->toDateString(),
            'currency' => $creditNote->currency,
            'subtotal' => $creditNote->subtotal,
            'tax_amount' => $creditNote->tax_amount,
            'total_amount' => $creditNote->total_amount,
            'status' => $creditNote->status->value,
            'status_label' => $creditNote->status->label(),
            'reason' => $creditNote->reason,
            'items_count' => $creditNote->items_count ?? $creditNote->items->count(),
            'supplier' => $creditNote->supplier === null ? null : [
                'encrypted_id' => $creditNote->supplier->encrypted_id,
                'code' => $creditNote->supplier->code,
                'name' => $creditNote->supplier->name,
            ],
            'supplier_invoice' => $creditNote->supplierInvoice === null ? null : [
                'encrypted_id' => $creditNote->supplierInvoice->encrypted_id,
                'invoice_number' => $creditNote->supplierInvoice->invoice_number,
                'reference' => $creditNote->supplierInvoice->reference,
            ],
            'supplier_return' => $creditNote->supplierReturn === null ? null : [
                'encrypted_id' => $creditNote->supplierReturn->encrypted_id,
                'reference' => $creditNote->supplierReturn->reference,
            ],
            'created_by' => $creditNote->createdBy?->name,
            'validated_by' => $creditNote->validatedBy?->name,
            'validated_at' => $creditNote->validated_at?->toIso8601String(),
        ];

        if ($includeItems) {
            $payload['items'] = $creditNote->items->map(fn (SupplierCreditNoteItem $item): array => [
                'encrypted_id' => $item->encrypted_id,
                'supplier_invoice_item_encrypted_id' => $item->supplierInvoiceItem?->encrypted_id,
                'supplier_invoice_item_description' => $item->supplierInvoiceItem?->product?->name ?? $item->supplierInvoiceItem?->description,
                'supplier_invoice_item_accounting_reference' => $item->supplierInvoiceItem?->accounting_reference,
                'description' => $item->description,
                'subtotal' => $item->subtotal,
                'tax_amount' => $item->tax_amount,
                'total_amount' => $item->total_amount,
                'reason' => $item->reason,
            ])->values();
        }

        return $payload;
    }
}
