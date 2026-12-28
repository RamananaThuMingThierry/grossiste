<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashCountStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashSessionCountManagement\ActionCashSessionCountRequest;
use App\Http\Requests\CashSessionCountManagement\StoreCashSessionCountRequest;
use App\Http\Requests\CashSessionCountManagement\UpdateCashSessionCountRequest;
use App\Models\CashSessionCount;
use App\Services\CashSessionCountManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionCountManagementController extends Controller
{
    public function index(Request $request, CashSessionCountManagementService $service): JsonResponse
    {
        $result = $service->index($request->user());

        return response()->json([
            'counts' => $result['counts']->map(fn (CashSessionCount $count): array => $this->payload($count))->values(),
            'denominations' => $result['denominations']->map(fn ($denomination): array => ['encrypted_id' => $denomination->encrypted_id, 'name' => $denomination->name, 'value' => $denomination->value, 'type' => $denomination->type->value, 'currency' => $denomination->currency])->values(),
            'sessions' => $result['sessions']->map(fn ($session): array => ['encrypted_id' => $session->encrypted_id, 'reference' => $session->reference, 'currency' => $session->currency, 'register' => $session->cashRegister?->name])->values(),
            'abilities' => ['create' => $request->user()->can('cash_session_counts.create'), 'verify' => $request->user()->can('cash_session_counts.verify')],
        ]);
    }

    public function store(StoreCashSessionCountRequest $request, CashSessionCountManagementService $service): JsonResponse
    {
        return response()->json(['count' => $this->payload($service->create($request->validated(), $request->user())), 'message' => 'Brouillon de comptage créé.'], 201);
    }

    public function update(UpdateCashSessionCountRequest $request, CashSessionCountManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $count = $service->update($data['encrypted_id'], $data, $request->user());

        return response()->json(['count' => $this->payload($count), 'message' => 'Comptage enregistré.']);
    }

    public function submit(ActionCashSessionCountRequest $request, CashSessionCountManagementService $service): JsonResponse
    {
        return response()->json(['count' => $this->payload($service->submit($request->validated('encrypted_id'), $request->user())), 'message' => 'Comptage soumis.']);
    }

    public function verify(ActionCashSessionCountRequest $request, CashSessionCountManagementService $service): JsonResponse
    {
        return response()->json(['count' => $this->payload($service->review($request->validated('encrypted_id'), true, $request->user(), $request->validated('notes'))), 'message' => 'Comptage vérifié.']);
    }

    public function reject(ActionCashSessionCountRequest $request, CashSessionCountManagementService $service): JsonResponse
    {
        return response()->json(['count' => $this->payload($service->review($request->validated('encrypted_id'), false, $request->user(), $request->validated('notes'))), 'message' => 'Comptage rejeté.']);
    }

    /** @return array<string, mixed> */
    private function payload(CashSessionCount $count): array
    {
        return [
            'encrypted_id' => $count->encrypted_id,
            'reference' => $count->reference,
            'type' => $count->type->value,
            'status' => $count->status->value,
            'currency' => $count->currency,
            'expected_amount' => $count->is_blind_count && $count->status === CashCountStatus::DRAFT ? null : $count->expected_amount,
            'counted_amount' => $count->counted_amount,
            'difference_amount' => $count->difference_amount,
            'is_blind_count' => $count->is_blind_count,
            'notes' => $count->notes,
            'counted_at' => $count->counted_at?->toIso8601String(),
            'session' => ['encrypted_id' => $count->cashSession->encrypted_id, 'reference' => $count->cashSession->reference, 'register' => $count->cashSession->cashRegister?->name, 'status' => $count->cashSession->status->value],
            'counter' => $count->counter?->name,
            'items' => $count->items->map(fn ($item): array => ['denomination_encrypted_id' => $item->denomination?->encrypted_id, 'name' => $item->denomination_name, 'value' => $item->denomination_value, 'quantity' => $item->quantity, 'total_amount' => $item->total_amount])->values(),
        ];
    }
}
