<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingDepositLedgerManagement\PackagingDepositLedgerIndexRequest;
use App\Models\DepositLedger;
use App\Services\PackagingDepositLedgerManagementService;
use Illuminate\Http\JsonResponse;

class PackagingDepositLedgerManagementController extends Controller
{
    public function index(
        PackagingDepositLedgerIndexRequest $request,
        PackagingDepositLedgerManagementService $service,
    ): JsonResponse {
        $filters = $request->validated();
        $ledgers = $service->ledgers($filters, (int) ($filters['per_page'] ?? 10));

        return response()->json([
            'data' => collect($ledgers->items())
                ->map(fn (DepositLedger $ledger): array => $this->ledgerPayload($ledger))
                ->values(),
            'meta' => [
                'current_page' => $ledgers->currentPage(),
                'last_page' => $ledgers->lastPage(),
                'total' => $ledgers->total(),
            ],
            'packagings' => $service->packagingOptions(),
            'currency' => $service->companyCurrency(),
        ]);
    }

    /** @return array<string, mixed> */
    private function ledgerPayload(DepositLedger $ledger): array
    {
        return [
            'encrypted_id' => $ledger->encrypted_id,
            'packaging' => [
                'encrypted_id' => $ledger->packaging?->encrypted_id,
                'code' => $ledger->packaging?->code,
                'name' => $ledger->packaging?->name ?? 'Emballage supprimé',
                'size' => $ledger->packaging?->size,
            ],
            'previous_amount' => $ledger->previous_amount,
            'new_amount' => $ledger->new_amount,
            'change_amount' => number_format((float) $ledger->new_amount - (float) $ledger->previous_amount, 2, '.', ''),
            'effective_at' => $ledger->effective_at?->toIso8601String(),
            'changed_by' => $ledger->changedBy?->name ?? 'Utilisateur supprimé',
            'reason' => $ledger->reason,
        ];
    }
}
