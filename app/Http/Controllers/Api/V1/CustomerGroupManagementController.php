<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerGroupManagement\CustomerGroupIndexRequest;
use App\Http\Requests\CustomerGroupManagement\CustomerGroupRequest;
use App\Http\Requests\CustomerGroupManagement\DeleteCustomerGroupRequest;
use App\Http\Requests\CustomerGroupManagement\RestoreCustomerGroupRequest;
use App\Models\CustomerGroup;
use App\Services\CustomerGroupManagementService;
use Illuminate\Http\JsonResponse;

class CustomerGroupManagementController extends Controller
{
    public function index(CustomerGroupIndexRequest $request, CustomerGroupManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $customerGroups = $service->customerGroups($filters, (int) ($filters['per_page'] ?? 10));
        $actor = $request->user();

        return response()->json([
            'data' => collect($customerGroups->items())->map(fn (CustomerGroup $customerGroup): array => $this->payload($customerGroup))->values(),
            'meta' => [
                'current_page' => $customerGroups->currentPage(),
                'last_page' => $customerGroups->lastPage(),
                'total' => $customerGroups->total(),
            ],
            'abilities' => [
                'create' => $actor->can('customer_groups.create'),
                'update' => $actor->can('customer_groups.update'),
                'delete' => $actor->can('customer_groups.delete'),
                'restore' => $actor->can('customer_groups.restore'),
            ],
        ]);
    }

    public function store(CustomerGroupRequest $request, CustomerGroupManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_group' => $this->payload($service->create($request->validated())),
            'message' => 'Groupe de clients créé.',
        ], 201);
    }

    public function update(CustomerGroupRequest $request, CustomerGroupManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_group' => $this->payload($service->update($request->validated())),
            'message' => 'Groupe de clients mis à jour.',
        ]);
    }

    public function destroy(DeleteCustomerGroupRequest $request, CustomerGroupManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Groupe de clients supprimé.']);
    }

    public function restore(RestoreCustomerGroupRequest $request, CustomerGroupManagementService $service): JsonResponse
    {
        return response()->json([
            'customer_group' => $this->payload($service->restore($request->validated('encrypted_id'))),
            'message' => 'Groupe de clients restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(CustomerGroup $customerGroup): array
    {
        return [
            'encrypted_id' => $customerGroup->encrypted_id,
            'code' => $customerGroup->code,
            'name' => $customerGroup->name,
            'description' => $customerGroup->description,
            'is_active' => $customerGroup->is_active,
            'sort_order' => $customerGroup->sort_order,
            'customers_count' => $customerGroup->customers_count ?? 0,
            'deleted_at' => $customerGroup->deleted_at,
        ];
    }
}
