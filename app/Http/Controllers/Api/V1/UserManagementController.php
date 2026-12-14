<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\DeleteUserRequest;
use App\Http\Requests\UserManagement\RestoreUserRequest;
use App\Http\Requests\UserManagement\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request, UserManagementService $service): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'trashed' => ['sometimes', 'boolean'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'PENDING', 'BLOCKED'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'sort_by' => ['nullable', Rule::in(['name', 'matricule', 'phone', 'roles', 'status'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $users = $service->users(
            trim($filters['search'] ?? ''),
            (bool) ($filters['trashed'] ?? false),
            $filters['status'] ?? null,
            $filters['sort_by'] ?? 'name',
            $filters['sort_direction'] ?? 'asc',
            (int) ($filters['per_page'] ?? 10),
        );
        $actor = $request->user();
        $isSuperAdmin = $actor->hasRole(RoleEnum::SUPER_ADMIN->value);

        return response()->json([
            'data' => collect($users->items())->map(fn (User $user): array => [
                'encrypted_id' => $user->encrypted_id,
                'name' => $user->name,
                'matricule' => $user->matricule,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar ? Storage::disk('public')->url($user->avatar) : null,
                'status' => $user->status,
                'last_login_at' => $user->last_login_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $user->roles->pluck('name')->values(),
                'deleted_at' => $user->deleted_at,
                'is_current_user' => $user->is($actor),
            ])->values(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
            'roles' => $service->roles()->map(fn (Role $role): array => [
                'name' => $role->name,
                'assignable' => $actor->can('users.assign_roles') && (
                    $isSuperAdmin || ! in_array($role->name, [RoleEnum::ADMIN->value, RoleEnum::SUPER_ADMIN->value], true)
                ),
            ])->values(),
            'abilities' => [
                'create' => $actor->can('users.create'),
                'update' => $actor->can('users.update'),
                'delete' => $actor->can('users.delete'),
                'restore' => $actor->can('users.restore'),
                'assign_roles' => $actor->can('users.assign_roles'),
            ],
        ]);
    }

    public function store(UserRequest $request, UserManagementService $service): JsonResponse
    {
        $user = $service->createUser($request->user(), $request->validated());

        return response()->json(['message' => 'Utilisateur créé.', 'encrypted_id' => $user->encrypted_id], 201);
    }

    public function update(UserRequest $request, UserManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $encryptedId = $data['encrypted_id'];
        $user = $service->updateUser($request->user(), $encryptedId, $data);

        return response()->json(['message' => 'Utilisateur mis à jour.', 'encrypted_id' => $user->encrypted_id]);
    }

    public function destroy(DeleteUserRequest $request, UserManagementService $service): JsonResponse
    {
        $service->deleteUser($request->user(), $request->validated('encrypted_id'));

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    public function restore(RestoreUserRequest $request, UserManagementService $service): JsonResponse
    {
        $user = $service->restoreUser($request->validated('encrypted_id'));

        return response()->json(['message' => 'Utilisateur restauré.', 'encrypted_id' => $user->encrypted_id]);
    }
}
