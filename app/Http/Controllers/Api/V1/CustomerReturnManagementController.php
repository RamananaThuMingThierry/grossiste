<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerReturnManagement\CustomerReturnActionRequest;
use App\Http\Requests\CustomerReturnManagement\CustomerReturnIndexRequest;
use App\Http\Requests\CustomerReturnManagement\CustomerReturnRequest;
use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Services\CustomerReturnManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerReturnManagementController extends Controller
{
    public function index(CustomerReturnIndexRequest $request, CustomerReturnManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $returns = $service->returns($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json(['data' => collect($returns->items())->map(fn (CustomerReturn $return): array => $this->payload($return, false))->values(), 'meta' => ['current_page' => $returns->currentPage(), 'last_page' => $returns->lastPage(), 'total' => $returns->total()], 'abilities' => ['create' => $actor->can('customer_returns.create'), 'update' => $actor->can('customer_returns.update'), 'verify' => $actor->can('customer_returns.verify'), 'cancel' => $actor->can('customer_returns.cancel')]]);
    }

    public function options(CustomerReturnManagementService $service): JsonResponse
    {
        return response()->json(['delivery_notes' => $service->options()]);
    }

    public function details(Request $request, CustomerReturnManagementService $service): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);

        return response()->json(['customer_return' => $this->payload($service->customerReturn($data['encrypted_id']))]);
    }

    public function store(CustomerReturnRequest $request, CustomerReturnManagementService $service): JsonResponse
    {
        $return = $service->create($request->validated(), $request->user());

        return response()->json(['customer_return' => $this->payload($return), 'message' => 'Retour client enregistré en brouillon.'], 201);
    }

    public function update(CustomerReturnRequest $request, CustomerReturnManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $return = $service->update($data['encrypted_id'], $data);

        return response()->json(['customer_return' => $this->payload($return), 'message' => 'Retour client mis à jour.']);
    }

    public function verify(CustomerReturnActionRequest $request, CustomerReturnManagementService $service): JsonResponse
    {
        $return = $service->verify($request->validated('encrypted_id'), $request->user());

        return response()->json(['customer_return' => $this->payload($return), 'message' => 'Retour client vérifié et stock mis à jour.']);
    }

    public function cancel(CustomerReturnActionRequest $request, CustomerReturnManagementService $service): JsonResponse
    {
        $return = $service->cancel($request->validated('encrypted_id'));

        return response()->json(['customer_return' => $this->payload($return), 'message' => 'Brouillon de retour client annulé.']);
    }

    /** @return array<string, mixed> */
    private function payload(CustomerReturn $return, bool $includeItems = true): array
    {
        $payload = ['encrypted_id' => $return->encrypted_id, 'reference' => $return->reference, 'return_date' => $return->return_date?->toDateString(), 'status' => $return->status->value, 'status_label' => $return->status->label(), 'reason' => $return->reason, 'notes' => $return->notes, 'items_count' => $return->items_count ?? $return->items->count(), 'customer' => $return->customer === null ? null : ['code' => $return->customer->code, 'name' => $return->customer->name], 'delivery_note' => $return->deliveryNote === null ? null : ['encrypted_id' => $return->deliveryNote->encrypted_id, 'reference' => $return->deliveryNote->reference], 'warehouse' => $return->warehouse === null ? null : ['code' => $return->warehouse->code, 'name' => $return->warehouse->name], 'created_by' => $return->createdBy?->name, 'verified_by' => $return->verifiedBy?->name, 'verified_at' => $return->verified_at?->toIso8601String()];
        if ($includeItems) {
            $payload['items'] = $return->items->map(fn (CustomerReturnItem $item): array => ['encrypted_id' => $item->encrypted_id, 'delivery_note_item_encrypted_id' => $item->deliveryNoteItem?->encrypted_id, 'product_name' => $item->deliveryNoteItem?->product_name ?? $item->deliveryNoteItem?->product?->name ?? $item->description, 'item_reference' => $item->deliveryNoteItem?->item_reference, 'document_unit' => $item->document_unit, 'document_quantity' => $item->document_quantity, 'condition' => $item->condition, 'reason' => $item->reason, 'observations' => $item->observations])->values();
        }

        return $payload;
    }
}
