<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashSessionStatus;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashSessionManagement\CancelCashSessionRequest;
use App\Http\Requests\CashSessionManagement\CashSessionActionRequest;
use App\Http\Requests\CashSessionManagement\CloseCashSessionRequest;
use App\Http\Requests\CashSessionManagement\OpenCashSessionRequest;
use App\Models\CashSession;
use App\Services\CashSessionManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashSessionManagementController extends Controller
{
    public function index(Request $request, CashSessionManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(CashSessionStatus::class)],
            'register_encrypted_id' => ['nullable', 'string', 'max:500'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ]);
        $sessions = $service->sessions($filters, (int) ($filters['per_page'] ?? 20), $request->user());
        $actor = $request->user();

        return response()->json([
            'data' => collect($sessions->items())->map(fn (CashSession $cashSession): array => $this->sessionPayload($cashSession))->values(),
            'meta' => ['current_page' => $sessions->currentPage(), 'last_page' => $sessions->lastPage(), 'total' => $sessions->total()],
            'abilities' => [
                'open' => $actor->can('cash_sessions.open'),
                'close' => $actor->can('cash_sessions.close'),
                'validate' => $actor->can('cash_sessions.validate'),
                'cancel' => $actor->can('cash_sessions.cancel'),
                'cashier' => $actor->hasRole(RoleEnum::CASHIER->value),
            ],
        ]);
    }

    public function openOptions(Request $request, CashSessionManagementService $service): JsonResponse
    {
        $registers = $service->openOptions($request->user());

        return response()->json([
            'registers' => $registers->map(fn ($register): array => [
                'encrypted_id' => $register->encrypted_id,
                'code' => $register->code,
                'name' => $register->name,
                'currency' => $register->currency,
                'requires_closing_validation' => $register->requires_closing_validation,
                'blind_count_enabled' => $register->blind_count_enabled,
                'warehouse' => $register->warehouse?->name,
                'denominations' => $service->activeDenominations($register->currency)->map(fn ($denomination): array => [
                    'encrypted_id' => $denomination->encrypted_id,
                    'name' => $denomination->name,
                    'value' => $denomination->value,
                    'type' => $denomination->type->value,
                ])->values(),
            ])->values(),
            'active_session' => ($activeSession = $service->activeSession($request->user())) === null ? null : $this->sessionPayload($activeSession),
        ]);
    }

    public function store(OpenCashSessionRequest $request, CashSessionManagementService $service): JsonResponse
    {
        $cashSession = $service->open($request->validated(), $request->user());

        return response()->json([
            'cash_session' => $this->sessionPayload($cashSession),
            'message' => 'Session de caisse ouverte.',
        ], 201);
    }

    public function close(CloseCashSessionRequest $request, CashSessionManagementService $service): JsonResponse
    {
        $cashSession = $service->close($request->validated(), $request->user());

        return response()->json([
            'cash_session' => $this->sessionPayload($cashSession),
            'message' => $cashSession->status === CashSessionStatus::PENDING_VALIDATION
                ? 'La clôture a été envoyée pour validation.'
                : 'Session de caisse clôturée.',
        ]);
    }

    public function validateSession(CashSessionActionRequest $request, CashSessionManagementService $service): JsonResponse
    {
        $cashSession = $service->validateSession($request->validated('encrypted_id'), $request->user());

        return response()->json(['cash_session' => $this->sessionPayload($cashSession), 'message' => 'Clôture de session validée.']);
    }

    public function cancel(CancelCashSessionRequest $request, CashSessionManagementService $service): JsonResponse
    {
        $cashSession = $service->cancel($request->validated(), $request->user());

        return response()->json(['cash_session' => $this->sessionPayload($cashSession), 'message' => 'Session de caisse annulée.']);
    }

    /** @return array<string, mixed> */
    private function sessionPayload(CashSession $cashSession): array
    {
        return [
            'encrypted_id' => $cashSession->encrypted_id,
            'reference' => $cashSession->reference,
            'status' => $cashSession->status->value,
            'status_label' => $cashSession->status->label(),
            'currency' => $cashSession->currency,
            'opening_amount' => $cashSession->opening_amount,
            'total_cash_in' => $cashSession->total_cash_in,
            'total_cash_out' => $cashSession->total_cash_out,
            'expected_amount' => $cashSession->expected_amount,
            'counted_amount' => $cashSession->counted_amount,
            'difference_amount' => $cashSession->difference_amount,
            'opened_at' => $cashSession->opened_at?->toIso8601String(),
            'closed_at' => $cashSession->closed_at?->toIso8601String(),
            'opening_notes' => $cashSession->opening_notes,
            'closing_notes' => $cashSession->closing_notes,
            'cancellation_reason' => $cashSession->cancellation_reason,
            'cash_register' => $cashSession->cashRegister === null ? null : [
                'code' => $cashSession->cashRegister->code,
                'name' => $cashSession->cashRegister->name,
                'warehouse' => $cashSession->cashRegister->warehouse?->name,
            ],
            'user' => $cashSession->user === null ? null : [
                'name' => $cashSession->user->name,
                'matricule' => $cashSession->user->matricule,
            ],
        ];
    }
}
