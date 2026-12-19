<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerAccountManagement\CustomerAccountMovementRequest;
use App\Http\Requests\CustomerAccountManagement\CustomerAccountRequest;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;
use App\Services\CustomerAccountManagementService;
use Illuminate\Http\JsonResponse;

class CustomerAccountManagementController extends Controller
{
    public function store(CustomerAccountRequest $request, CustomerAccountManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $account = $service->createAccount($data['customer_encrypted_id'], $data);

        return response()->json(['account' => $this->accountPayload($account), 'message' => 'Compte client créé.'], 201);
    }

    public function update(CustomerAccountRequest $request, CustomerAccountManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $account = $service->updateAccount($data['customer_encrypted_id'], $data['account_encrypted_id'], $data);

        return response()->json(['account' => $this->accountPayload($account), 'message' => 'Compte client mis à jour.']);
    }

    public function storeMovement(CustomerAccountMovementRequest $request, CustomerAccountManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $movement = $service->createMovement($data['customer_encrypted_id'], $data['account_encrypted_id'], $data, (int) $request->user()->getKey());

        return response()->json(['movement' => $this->movementPayload($movement), 'message' => 'Mouvement enregistré.'], 201);
    }

    /** @return array<string, mixed> */
    private function accountPayload(CustomerAccount $account): array
    {
        return ['encrypted_id' => $account->encrypted_id, 'currency' => $account->currency, 'balance' => $account->balance, 'last_movement_at' => $account->last_movement_at?->toIso8601String(), 'is_active' => $account->is_active];
    }

    /** @return array<string, mixed> */
    private function movementPayload(CustomerAccountMovement $movement): array
    {
        return ['encrypted_id' => $movement->encrypted_id, 'reference' => $movement->reference, 'type' => $movement->type, 'debit' => $movement->debit, 'credit' => $movement->credit, 'balance_before' => $movement->balance_before, 'balance_after' => $movement->balance_after, 'document_reference' => $movement->document_reference, 'description' => $movement->description, 'notes' => $movement->notes, 'occurred_at' => $movement->occurred_at?->toIso8601String(), 'created_by' => $movement->creator?->name];
    }
}
