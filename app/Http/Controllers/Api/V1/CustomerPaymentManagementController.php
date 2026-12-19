<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerPaymentManagement\CustomerPaymentActionRequest;
use App\Http\Requests\CustomerPaymentManagement\CustomerPaymentIndexRequest;
use App\Http\Requests\CustomerPaymentManagement\CustomerPaymentRequest;
use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Services\CustomerPaymentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerPaymentManagementController extends Controller
{
    public function index(CustomerPaymentIndexRequest $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        if (isset($filters['customer_encrypted_id'])) {
            $filters['customer_id'] = $service->customerId($filters['customer_encrypted_id']);
        }
        $payments = $service->payments($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json(['data' => collect($payments->items())->map(fn (CustomerPayment $payment): array => $this->payload($payment, false))->values(), 'meta' => ['current_page' => $payments->currentPage(), 'last_page' => $payments->lastPage(), 'total' => $payments->total()], 'abilities' => ['create' => $actor->can('customer_payments.create'), 'update' => $actor->can('customer_payments.update'), 'validate' => $actor->can('customer_payments.validate'), 'cancel' => $actor->can('customer_payments.cancel')]]);
    }

    public function options(Request $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $data = $request->validate(['customer_encrypted_id' => ['nullable', 'string', 'max:500'], 'currency' => ['nullable', 'string', 'size:3']]);

        return response()->json($service->options($data['customer_encrypted_id'] ?? null, $data['currency'] ?? null));
    }

    public function details(Request $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['customer_payment' => $this->payload($service->payment($data['encrypted_id']))]);
    }

    public function store(CustomerPaymentRequest $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $payment = $service->create($request->validated(), $request->user());

        return response()->json(['customer_payment' => $this->payload($payment), 'message' => 'Règlement client enregistré en brouillon.'], 201);
    }

    public function update(CustomerPaymentRequest $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $payment = $service->update($data['encrypted_id'], $data, $request->user());

        return response()->json(['customer_payment' => $this->payload($payment), 'message' => 'Règlement client mis à jour.']);
    }

    public function validatePayment(CustomerPaymentActionRequest $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $payment = $service->validatePayment($request->validated('encrypted_id'), $request->user());

        return response()->json(['customer_payment' => $this->payload($payment), 'message' => 'Règlement client validé et imputé aux factures.']);
    }

    public function cancel(CustomerPaymentActionRequest $request, CustomerPaymentManagementService $service): JsonResponse
    {
        $payment = $service->cancel($request->validated('encrypted_id'));

        return response()->json(['customer_payment' => $this->payload($payment), 'message' => 'Brouillon de règlement client annulé.']);
    }

    /** @return array<string, mixed> */
    private function payload(CustomerPayment $payment, bool $includeAllocations = true): array
    {
        $payload = ['encrypted_id' => $payment->encrypted_id, 'reference' => $payment->reference, 'amount' => $payment->amount, 'allocated_amount' => $payment->allocations_sum_amount ?? $payment->allocations->sum('amount'), 'allocations_count' => $payment->allocations_count ?? $payment->allocations->count(), 'currency' => $payment->currency, 'external_reference' => $payment->external_reference, 'payment_date' => $payment->payment_date?->toDateString(), 'status' => $payment->status->value, 'status_label' => $payment->status->label(), 'notes' => $payment->notes, 'customer' => $payment->customer === null ? null : ['encrypted_id' => $payment->customer->encrypted_id, 'code' => $payment->customer->code, 'name' => $payment->customer->name], 'payment_method' => $payment->paymentMethod === null ? null : ['encrypted_id' => $payment->paymentMethod->encrypted_id, 'code' => $payment->paymentMethod->code, 'name' => $payment->paymentMethod->name, 'type' => $payment->paymentMethod->type?->value, 'requires_reference' => $payment->paymentMethod->requires_reference], 'created_by' => $payment->createdBy?->name, 'validated_by' => $payment->validatedBy?->name, 'validated_at' => $payment->validated_at?->toIso8601String()];
        if ($includeAllocations) {
            $payload['allocations'] = $payment->allocations->map(fn (CustomerPaymentAllocation $allocation): array => ['encrypted_id' => $allocation->encrypted_id, 'customer_invoice_encrypted_id' => $allocation->customerInvoice?->encrypted_id, 'amount' => $allocation->amount, 'allocated_at' => $allocation->allocated_at?->toIso8601String(), 'allocated_by' => $allocation->allocatedBy?->name, 'invoice' => $allocation->customerInvoice === null ? null : ['reference' => $allocation->customerInvoice->reference, 'invoice_number' => $allocation->customerInvoice->invoice_number, 'total_amount' => $allocation->customerInvoice->total_amount, 'currency' => $allocation->customerInvoice->currency]])->values();
        }

        return $payload;
    }
}
