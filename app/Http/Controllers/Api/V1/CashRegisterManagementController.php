<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CashRegisterManagement\AssignCashRegisterUsersRequest;
use App\Http\Requests\CashRegisterManagement\CashRegisterRequest;
use App\Http\Requests\CashRegisterManagement\DeleteCashRegisterRequest;
use App\Http\Requests\CashRegisterManagement\RestoreCashRegisterRequest;
use App\Models\CashRegister;
use App\Services\CashRegisterManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashRegisterManagementController extends Controller
{
    public function index(Request $request, CashRegisterManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ]);
        $registers = $service->registers(
            trim($filters['search'] ?? ''),
            isset($filters['status']) ? $filters['status'] === 'active' : null,
            (bool) ($filters['trashed'] ?? false),
            (int) ($filters['per_page'] ?? 10),
        );
        $actor = $request->user();

        return response()->json([
            'data' => collect($registers->items())->map(fn (CashRegister $register): array => $this->registerPayload($register))->values(),
            'meta' => ['current_page' => $registers->currentPage(), 'last_page' => $registers->lastPage(), 'total' => $registers->total()],
            'warehouses' => $service->warehouses()->map(fn ($warehouse): array => [
                'id' => $warehouse->id, 'code' => $warehouse->code, 'name' => $warehouse->name,
            ])->values(),
            'abilities' => [
                'create' => $actor->can('cash_registers.create'),
                'update' => $actor->can('cash_registers.update'),
                'delete' => $actor->can('cash_registers.delete'),
                'restore' => $actor->can('cash_registers.restore'),
                'assign_users' => $actor->can('cash_registers.assign_users'),
            ],
        ]);
    }

    public function store(CashRegisterRequest $request, CashRegisterManagementService $service): JsonResponse
    {
        $register = $service->create($request->user(), $request->validated());

        return response()->json(['register' => $this->registerPayload($register), 'message' => 'Caisse créée.'], 201);
    }

    public function update(CashRegisterRequest $request, CashRegisterManagementService $service): JsonResponse
    {
        $register = $service->update($request->validated());

        return response()->json(['register' => $this->registerPayload($register), 'message' => 'Caisse mise à jour.']);
    }

    public function destroy(DeleteCashRegisterRequest $request, CashRegisterManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Caisse archivée.']);
    }

    public function restore(RestoreCashRegisterRequest $request, CashRegisterManagementService $service): JsonResponse
    {
        $register = $service->restore($request->validated('encrypted_id'));

        return response()->json(['register' => $this->registerPayload($register), 'message' => 'Caisse restaurée.']);
    }

    public function assignmentOptions(Request $request, CashRegisterManagementService $service): JsonResponse
    {
        $validated = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $options = $service->assignmentOptions($validated['encrypted_id']);
        $assignedUserIds = $options['assigned_user_ids']->flip();
        $users = $options['users']->map(fn ($user): array => [
            'encrypted_id' => $user->encrypted_id,
            'name' => $user->name,
            'matricule' => $user->matricule,
            'email' => $user->email,
            'status' => $user->status,
            'is_assigned' => $assignedUserIds->has($user->id),
        ])->values();

        return response()->json([
            'cash_register' => $this->registerPayload($options['cash_register']),
            'users' => $users,
            'assigned_user_ids' => $users->where('is_assigned', true)->pluck('encrypted_id')->values(),
        ]);
    }

    public function assignUsers(AssignCashRegisterUsersRequest $request, CashRegisterManagementService $service): JsonResponse
    {
        $validated = $request->validated();
        $service->assignUsers($validated['encrypted_id'], $validated['user_encrypted_ids'], $request->user());

        return response()->json(['message' => 'Les accès à la caisse ont été mis à jour.']);
    }

    /** @return array<string, mixed> */
    private function registerPayload(CashRegister $register): array
    {
        return [
            'encrypted_id' => $register->encrypted_id,
            'warehouse_id' => $register->warehouse_id,
            'warehouse' => $register->warehouse ? ['code' => $register->warehouse->code, 'name' => $register->warehouse->name] : null,
            'code' => $register->code,
            'name' => $register->name,
            'description' => $register->description,
            'location' => $register->location,
            'currency' => $register->currency,
            'requires_closing_validation' => $register->requires_closing_validation,
            'blind_count_enabled' => $register->blind_count_enabled,
            'is_active' => $register->is_active,
            'deleted_at' => $register->deleted_at,
        ];
    }
}
