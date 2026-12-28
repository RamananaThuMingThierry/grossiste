<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashMovementDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashMovementManagement\CashMovementRequest;
use App\Http\Requests\CashMovementManagement\ReverseCashMovementRequest;
use App\Models\CashMovement;
use App\Services\CashMovementManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashMovementManagementController extends Controller
{
    public function index(Request $request, CashMovementManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'direction' => ['nullable', Rule::in(array_column(CashMovementDirection::cases(), 'value'))],
            'session_encrypted_id' => ['nullable', 'string', 'max:500'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ]);
        $movements = $service->movements($filters, (int) ($filters['per_page'] ?? 20), $request->user());
        $actor = $request->user();

        return response()->json([
            'data' => collect($movements->items())->map(fn (CashMovement $cashMovement): array => $this->payload($cashMovement))->values(),
            'meta' => ['current_page' => $movements->currentPage(), 'last_page' => $movements->lastPage(), 'total' => $movements->total()],
            'abilities' => [
                'create' => $actor->can('cash_movements.create'),
                'reverse' => $actor->can('cash_movements.reverse'),
            ],
        ]);
    }

    public function options(Request $request, CashMovementManagementService $service): JsonResponse
    {
        $options = $service->options($request->user());

        return response()->json([
            'sessions' => $options['sessions']->map(fn ($cashSession): array => [
                'encrypted_id' => $cashSession->encrypted_id,
                'reference' => $cashSession->reference,
                'currency' => $cashSession->currency,
                'cash_register' => $cashSession->cashRegister?->name,
                'user' => $cashSession->user?->name,
            ])->values(),
            'movement_types' => $options['movement_types']->map(fn ($movementType): array => [
                'encrypted_id' => $movementType->encrypted_id,
                'code' => $movementType->code,
                'name' => $movementType->name,
                'direction' => $movementType->direction->value,
                'requires_reason' => $movementType->requires_reason,
                'requires_attachment' => $movementType->requires_attachment,
            ])->values(),
            'payment_methods' => $options['payment_methods']->map(fn ($paymentMethod): array => [
                'encrypted_id' => $paymentMethod->encrypted_id,
                'code' => $paymentMethod->code,
                'name' => $paymentMethod->name,
                'requires_reference' => $paymentMethod->requires_reference,
                'requires_attachment' => $paymentMethod->requires_attachment,
            ])->values(),
        ]);
    }

    public function store(CashMovementRequest $request, CashMovementManagementService $service): JsonResponse
    {
        $cashMovement = $service->create($request->validated(), $request->user());

        return response()->json([
            'cash_movement' => $this->payload($cashMovement),
            'message' => 'Mouvement de caisse enregistré.',
        ], 201);
    }

    public function reverse(ReverseCashMovementRequest $request, CashMovementManagementService $service): JsonResponse
    {
        $cashMovement = $service->reverse($request->validated(), $request->user());

        return response()->json([
            'cash_movement' => $this->payload($cashMovement),
            'message' => 'Contre-passation enregistrée.',
        ], 201);
    }

    public function attachment(Request $request, CashMovementManagementService $service): StreamedResponse
    {
        $validated = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $cashMovement = $service->attachment($validated['encrypted_id'], $request->user());

        return Storage::disk('local')->download($cashMovement->attachment, basename($cashMovement->attachment));
    }

    /** @return array<string, mixed> */
    private function payload(CashMovement $cashMovement): array
    {
        return [
            'encrypted_id' => $cashMovement->encrypted_id,
            'reference' => $cashMovement->reference,
            'direction' => $cashMovement->direction->value,
            'direction_label' => $cashMovement->direction === CashMovementDirection::IN ? 'Entrée' : 'Sortie',
            'amount' => $cashMovement->amount,
            'currency' => $cashMovement->currency,
            'document_reference' => $cashMovement->document_reference,
            'external_reference' => $cashMovement->external_reference,
            'description' => $cashMovement->description,
            'reason' => $cashMovement->reason,
            'occurred_at' => $cashMovement->occurred_at?->toIso8601String(),
            'has_attachment' => $cashMovement->attachment !== null,
            'attachment_name' => $cashMovement->attachment === null ? null : basename($cashMovement->attachment),
            'attachment_url' => $cashMovement->attachment === null ? null : '/api/admin/cash/movements/attachment?encrypted_id='.urlencode($cashMovement->encrypted_id),
            'is_reversal' => $cashMovement->reversal_of_id !== null,
            'reversal_of_reference' => $cashMovement->reversalOf?->reference,
            'reversed_by_reference' => $cashMovement->reversal?->reference,
            'is_reversed' => $cashMovement->reversal !== null,
            'cash_session' => $cashMovement->cashSession === null ? null : [
                'reference' => $cashMovement->cashSession->reference,
                'status' => $cashMovement->cashSession->status->value,
                'cash_register' => $cashMovement->cashSession->cashRegister?->name,
                'user' => $cashMovement->cashSession->user?->name,
            ],
            'movement_type' => $cashMovement->cashMovementType === null ? null : [
                'code' => $cashMovement->cashMovementType->code,
                'name' => $cashMovement->cashMovementType->name,
            ],
            'payment_method' => $cashMovement->paymentMethod === null ? null : [
                'code' => $cashMovement->paymentMethod->code,
                'name' => $cashMovement->paymentMethod->name,
                'requires_reference' => $cashMovement->paymentMethod->requires_reference,
                'requires_attachment' => $cashMovement->paymentMethod->requires_attachment,
            ],
            'created_by' => $cashMovement->createdBy?->name,
        ];
    }
}
