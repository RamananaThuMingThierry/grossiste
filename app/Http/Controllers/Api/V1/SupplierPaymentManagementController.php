<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierPaymentManagement\SupplierPaymentActionRequest;
use App\Http\Requests\SupplierPaymentManagement\SupplierPaymentIndexRequest;
use App\Http\Requests\SupplierPaymentManagement\SupplierPaymentRequest;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use App\Services\SupplierPaymentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierPaymentManagementController extends Controller
{
    public function index(SupplierPaymentIndexRequest $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        if (isset($filters['supplier_encrypted_id'])) {
            $filters['supplier_id'] = $service->supplierId($filters['supplier_encrypted_id']);
        }

        $payments = $service->payments($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($payments->items())->map(fn (SupplierPayment $payment): array => $this->paymentPayload($payment, false))->values(),
            'meta' => ['current_page' => $payments->currentPage(), 'last_page' => $payments->lastPage(), 'total' => $payments->total()],
            'abilities' => [
                'create' => $actor->can('supplier_payments.create'),
                'update' => $actor->can('supplier_payments.update'),
                'validate' => $actor->can('supplier_payments.validate'),
                'cancel' => $actor->can('supplier_payments.cancel'),
            ],
        ]);
    }

    public function options(Request $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $data = $request->validate([
            'supplier_encrypted_id' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        return response()->json($service->options($data['supplier_encrypted_id'] ?? null, $data['currency'] ?? null));
    }

    public function details(Request $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['supplier_payment' => $this->paymentPayload($service->payment($data['encrypted_id']))]);
    }

    public function store(SupplierPaymentRequest $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $payment = $service->create($request->validated(), $request->user());

        return response()->json([
            'supplier_payment' => $this->paymentPayload($payment),
            'message' => 'Règlement enregistré en brouillon.',
        ], 201);
    }

    public function update(SupplierPaymentRequest $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $payment = $service->update($data['encrypted_id'], $data, $request->user());

        return response()->json(['supplier_payment' => $this->paymentPayload($payment), 'message' => 'Règlement mis à jour.']);
    }

    public function validatePayment(SupplierPaymentActionRequest $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $payment = $service->validatePayment($request->validated('encrypted_id'), $request->user());

        return response()->json(['supplier_payment' => $this->paymentPayload($payment), 'message' => 'Règlement validé et imputé aux factures.']);
    }

    public function cancel(SupplierPaymentActionRequest $request, SupplierPaymentManagementService $service): JsonResponse
    {
        $payment = $service->cancel($request->validated('encrypted_id'));

        return response()->json(['supplier_payment' => $this->paymentPayload($payment), 'message' => 'Brouillon de règlement annulé.']);
    }

    /** @return array<string, mixed> */
    private function paymentPayload(SupplierPayment $payment, bool $includeAllocations = true): array
    {
        $payload = [
            'encrypted_id' => $payment->encrypted_id,
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'allocated_amount' => $payment->allocations_sum_amount ?? $payment->allocations->sum('amount'),
            'allocations_count' => $payment->allocations_count ?? $payment->allocations->count(),
            'currency' => $payment->currency,
            'external_reference' => $payment->external_reference,
            'payment_date' => $payment->payment_date?->toDateString(),
            'status' => $payment->status->value,
            'status_label' => $payment->status->label(),
            'notes' => $payment->notes,
            'supplier' => $payment->supplier === null ? null : [
                'encrypted_id' => $payment->supplier->encrypted_id,
                'code' => $payment->supplier->code,
                'name' => $payment->supplier->name,
            ],
            'payment_method' => $payment->paymentMethod === null ? null : [
                'encrypted_id' => $payment->paymentMethod->encrypted_id,
                'code' => $payment->paymentMethod->code,
                'name' => $payment->paymentMethod->name,
                'type' => $payment->paymentMethod->type?->value,
                'requires_reference' => $payment->paymentMethod->requires_reference,
            ],
            'created_by' => $payment->createdBy?->name,
            'validated_by' => $payment->validatedBy?->name,
            'validated_at' => $payment->validated_at?->toIso8601String(),
        ];

        if ($includeAllocations) {
            $payload['allocations'] = $payment->allocations->map(fn (SupplierPaymentAllocation $allocation): array => [
                'encrypted_id' => $allocation->encrypted_id,
                'supplier_invoice_encrypted_id' => $allocation->supplierInvoice?->encrypted_id,
                'amount' => $allocation->amount,
                'allocated_at' => $allocation->allocated_at?->toIso8601String(),
                'allocated_by' => $allocation->allocatedBy?->name,
                'invoice' => $allocation->supplierInvoice === null ? null : [
                    'reference' => $allocation->supplierInvoice->reference,
                    'invoice_number' => $allocation->supplierInvoice->invoice_number,
                    'total_amount' => $allocation->supplierInvoice->total_amount,
                    'currency' => $allocation->supplierInvoice->currency,
                ],
            ])->values();
        }

        return $payload;
    }
}
