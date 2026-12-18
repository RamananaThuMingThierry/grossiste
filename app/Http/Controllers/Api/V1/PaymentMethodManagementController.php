<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethodType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodManagement\DeletePaymentMethodRequest;
use App\Http\Requests\PaymentMethodManagement\PaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Services\PaymentMethodManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodManagementController extends Controller
{
    public function index(Request $request, PaymentMethodManagementService $service): JsonResponse
    {
        return response()->json([
            'payment_methods' => $service->paymentMethods()
                ->map(fn (PaymentMethod $paymentMethod): array => $this->paymentMethodPayload($paymentMethod))
                ->values(),
            'types' => collect(PaymentMethodType::cases())->map(fn (PaymentMethodType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'abilities' => [
                'create' => $request->user()->can('payment_methods.create'),
                'update' => $request->user()->can('payment_methods.update'),
                'delete' => $request->user()->can('payment_methods.delete'),
            ],
        ]);
    }

    public function store(PaymentMethodRequest $request, PaymentMethodManagementService $service): JsonResponse
    {
        $paymentMethod = $service->createPaymentMethod($request->validated());

        return response()->json([
            'payment_method' => $this->paymentMethodPayload($paymentMethod),
            'message' => 'Moyen de paiement créé.',
        ], 201);
    }

    public function update(PaymentMethodRequest $request, PaymentMethodManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $paymentMethod = $service->updatePaymentMethod($data['encrypted_id'], $data);

        return response()->json([
            'payment_method' => $this->paymentMethodPayload($paymentMethod),
            'message' => 'Moyen de paiement mis à jour.',
        ]);
    }

    public function destroy(DeletePaymentMethodRequest $request, PaymentMethodManagementService $service): JsonResponse
    {
        $service->deletePaymentMethod($request->validated('encrypted_id'));

        return response()->json(['message' => 'Moyen de paiement supprimé.']);
    }

    /** @return array<string, mixed> */
    private function paymentMethodPayload(PaymentMethod $paymentMethod): array
    {
        return [
            'encrypted_id' => $paymentMethod->encrypted_id,
            'code' => $paymentMethod->code,
            'name' => $paymentMethod->name,
            'type' => $paymentMethod->type->value,
            'type_label' => $paymentMethod->type->label(),
            'description' => $paymentMethod->description,
            'icon' => $paymentMethod->icon,
            'color' => $paymentMethod->color,
            'requires_reference' => $paymentMethod->requires_reference,
            'requires_attachment' => $paymentMethod->requires_attachment,
            'is_active' => $paymentMethod->is_active,
            'sort_order' => $paymentMethod->sort_order,
        ];
    }
}
