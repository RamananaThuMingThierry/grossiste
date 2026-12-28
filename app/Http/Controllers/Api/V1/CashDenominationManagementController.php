<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CashDenominationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashDenominationManagement\CashDenominationRequest;
use App\Http\Requests\CashDenominationManagement\DeleteCashDenominationRequest;
use App\Models\CashDenomination;
use App\Services\CashDenominationManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashDenominationManagementController extends Controller
{
    public function index(Request $request, CashDenominationManagementService $service): JsonResponse
    {
        return response()->json([
            'cash_denominations' => $service->all()->map(fn (CashDenomination $cashDenomination): array => $this->payload($cashDenomination))->values(),
            'types' => collect(CashDenominationType::cases())->map(fn (CashDenominationType $type): array => ['value' => $type->value, 'label' => $type === CashDenominationType::BANKNOTE ? 'Billet' : 'Pièce'])->values(),
            'abilities' => [
                'create' => $request->user()->can('cash_denominations.create'),
                'update' => $request->user()->can('cash_denominations.update'),
                'delete' => $request->user()->can('cash_denominations.delete'),
            ],
        ]);
    }

    public function store(CashDenominationRequest $request, CashDenominationManagementService $service): JsonResponse
    {
        $cashDenomination = $service->create($request->validated());

        return response()->json(['cash_denomination' => $this->payload($cashDenomination), 'message' => 'Dénomination créée.'], 201);
    }

    public function update(CashDenominationRequest $request, CashDenominationManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $cashDenomination = $service->update($data['encrypted_id'], $data);

        return response()->json(['cash_denomination' => $this->payload($cashDenomination), 'message' => 'Dénomination mise à jour.']);
    }

    public function destroy(DeleteCashDenominationRequest $request, CashDenominationManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Dénomination supprimée.']);
    }

    /** @return array<string, mixed> */
    private function payload(CashDenomination $cashDenomination): array
    {
        return [
            'encrypted_id' => $cashDenomination->encrypted_id,
            'currency' => $cashDenomination->currency,
            'name' => $cashDenomination->name,
            'value' => $cashDenomination->value,
            'type' => $cashDenomination->type->value,
            'type_label' => $cashDenomination->type === CashDenominationType::BANKNOTE ? 'Billet' : 'Pièce',
            'is_active' => $cashDenomination->is_active,
            'sort_order' => $cashDenomination->sort_order,
            'used_in_counts' => $cashDenomination->countItems()->exists(),
        ];
    }
}
