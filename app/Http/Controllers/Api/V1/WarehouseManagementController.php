<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WarehouseManagement\AssignWarehouseUsersRequest;
use App\Http\Requests\WarehouseManagement\DeleteWarehouseRequest;
use App\Http\Requests\WarehouseManagement\RemoveWarehouseUserRequest;
use App\Http\Requests\WarehouseManagement\RestoreWarehouseRequest;
use App\Http\Requests\WarehouseManagement\WarehouseRequest;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseManagementController extends Controller
{
    public function index(Request $request, WarehouseManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['code', 'name', 'city', 'is_main', 'is_active'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $warehouses = $service->warehouses(
            trim($filters['search'] ?? ''),
            isset($filters['status']) ? $filters['status'] === 'active' : null,
            (bool) ($filters['trashed'] ?? false),
            $filters['sort_by'] ?? 'name',
            $filters['sort_direction'] ?? 'asc',
            (int) ($filters['per_page'] ?? 10),
        );
        $actor = $request->user();

        return response()->json([
            'data' => collect($warehouses->items())
                ->map(fn (Warehouse $warehouse): array => $this->warehousePayload($warehouse))
                ->values(),
            'meta' => [
                'current_page' => $warehouses->currentPage(),
                'last_page' => $warehouses->lastPage(),
                'total' => $warehouses->total(),
            ],
            'abilities' => [
                'create' => $actor->can('warehouses.create'),
                'update' => $actor->can('warehouses.update'),
                'delete' => $actor->can('warehouses.delete'),
                'restore' => $actor->can('warehouses.restore'),
                'assign_users' => $actor->can('warehouses.assign_users'),
            ],
        ]);
    }

    public function store(WarehouseRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $warehouse = $service->createWarehouse($request->user(), $request->validated());

        return response()->json([
            'warehouse' => $this->warehousePayload($warehouse),
            'message' => 'Entrepôt créé.',
        ], 201);
    }

    public function update(WarehouseRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $warehouse = $service->updateWarehouse($data['encrypted_id'], $data);

        return response()->json([
            'warehouse' => $this->warehousePayload($warehouse),
            'message' => 'Entrepôt mis à jour.',
        ]);
    }

    public function destroy(DeleteWarehouseRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $service->deleteWarehouse($request->validated('encrypted_id'));

        return response()->json(['message' => 'Entrepôt supprimé.']);
    }

    public function restore(RestoreWarehouseRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $warehouse = $service->restoreWarehouse($request->validated('encrypted_id'));

        return response()->json([
            'warehouse' => $this->warehousePayload($warehouse),
            'message' => 'Entrepôt restauré.',
        ]);
    }

    public function show(Request $request, WarehouseManagementService $service): JsonResponse
    {
        $validated = $request->validate([
            'encrypted_id' => ['required', 'string', 'max:500'],
        ]);
        $details = $service->warehouseDetails($validated['encrypted_id']);

        return response()->json([
            'warehouse' => $this->warehousePayload($details['warehouse']),
            'assigned_users' => $details['users']->map(fn (User $user): array => [
                'encrypted_id' => $user->encrypted_id,
                'name' => $user->name,
                'matricule' => $user->matricule,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'is_default' => (bool) $user->pivot->is_default,
                'is_active' => (bool) $user->pivot->is_active,
                'assigned_by_name' => $user->assigned_by_name,
            ])->values(),
            'can_assign_users' => $request->user()->can('warehouses.assign_users'),
        ]);
    }

    public function assignmentOptions(Request $request, WarehouseManagementService $service): JsonResponse
    {
        $validated = $request->validate([
            'encrypted_id' => ['required', 'string', 'max:500'],
        ]);
        $options = $service->assignmentOptions($validated['encrypted_id']);
        $assignedUserIds = $options['assigned_user_ids']->flip();
        $users = $options['users']->map(fn (User $user): array => [
            'encrypted_id' => $user->encrypted_id,
            'name' => $user->name,
            'matricule' => $user->matricule,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_assigned' => $assignedUserIds->has($user->id),
        ])->values();

        return response()->json([
            'users' => $users,
            'assigned_user_ids' => $users->where('is_assigned', true)->pluck('encrypted_id')->values(),
        ]);
    }

    public function assignUsers(AssignWarehouseUsersRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $service->assignUsers($data['encrypted_id'], $data['user_encrypted_ids'], $request->user());

        return response()->json(['message' => 'Les utilisateurs de l’entrepôt ont été mis à jour.']);
    }

    public function removeUser(RemoveWarehouseUserRequest $request, WarehouseManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $service->removeUserFromWarehouse($data['encrypted_id'], $data['user_encrypted_id']);

        return response()->json(['message' => 'L’utilisateur a été retiré de cet entrepôt.']);
    }

    /** @return array<string, mixed> */
    private function warehousePayload(Warehouse $warehouse): array
    {
        return [
            'encrypted_id' => $warehouse->encrypted_id,
            'code' => $warehouse->code,
            'name' => $warehouse->name,
            'description' => $warehouse->description,
            'address' => $warehouse->address,
            'city' => $warehouse->city,
            'phone' => $warehouse->phone,
            'email' => $warehouse->email,
            'is_main' => $warehouse->is_main,
            'is_active' => $warehouse->is_active,
            'users_count' => $warehouse->users_count ?? $warehouse->users()->count(),
            'deleted_at' => $warehouse->deleted_at,
            'created_at' => $warehouse->created_at,
        ];
    }
}
