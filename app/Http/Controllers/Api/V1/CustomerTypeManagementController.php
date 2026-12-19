<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerTypeManagement\CustomerTypeIndexRequest;
use App\Http\Requests\CustomerTypeManagement\CustomerTypeRequest;
use App\Http\Requests\CustomerTypeManagement\DeleteCustomerTypeRequest;
use App\Http\Requests\CustomerTypeManagement\RestoreCustomerTypeRequest;
use App\Models\CustomerType;
use App\Services\CustomerTypeManagementService;
use Illuminate\Http\JsonResponse;

class CustomerTypeManagementController extends Controller
{
    public function index(CustomerTypeIndexRequest $request, CustomerTypeManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $customerTypes = $service->customerTypes($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($customerTypes->items())->map(fn (CustomerType $customerType): array => $this->payload($customerType))->values(),
            'meta' => [
                'current_page' => $customerTypes->currentPage(),
                'last_page' => $customerTypes->lastPage(),
                'total' => $customerTypes->total(),
            ],
            'abilities' => [
                'create' => $actor->can('customer_types.create'),
                'update' => $actor->can('customer_types.update'),
                'delete' => $actor->can('customer_types.delete'),
                'restore' => $actor->can('customer_types.restore'),
            ],
        ]);
    }

    public function store(CustomerTypeRequest $request, CustomerTypeManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_type' => $this->payload($service->create($request->validated())),
            'message' => 'Type de client créé.',
        ], 201);
    }

    public function update(CustomerTypeRequest $request, CustomerTypeManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_type' => $this->payload($service->update($request->validated())),
            'message' => 'Type de client mis à jour.',
        ]);
    }

    public function destroy(DeleteCustomerTypeRequest $request, CustomerTypeManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Type de client supprimé.']);
    }

    public function restore(RestoreCustomerTypeRequest $request, CustomerTypeManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_type' => $this->payload($service->restore($request->validated('encrypted_id'))),
            'message' => 'Type de client restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(CustomerType $customerType): array
    {
        return [
            'encrypted_id' => $customerType->encrypted_id,
            'code' => $customerType->code,
            'name' => $customerType->name,
            'description' => $customerType->description,
            'is_active' => $customerType->is_active,
            'sort_order' => $customerType->sort_order,
            'customers_count' => $customerType->customers_count ?? 0,
            'deleted_at' => $customerType->deleted_at,
        ];
    }
}
