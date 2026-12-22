<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSettings\CompanySettingsRequest;
use App\Http\Requests\AdminSettings\DeleteRoleRequest;
use App\Http\Requests\AdminSettings\RoleRequest;
use App\Models\CompanySetting;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AdminSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminSettingsController extends Controller
{
    public function showCompany(Request $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        return response()->json([
            'company' => $this->companyPayload($adminSettingsService->companySetting()),
            'can_update' => $request->user()->can('company.update'),
        ]);
    }

    public function updateCompany(CompanySettingsRequest $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        return response()->json([
            'company' => $this->companyPayload($adminSettingsService->saveCompanySetting($request->validated())),
            'message' => 'Les informations de l’entreprise ont été enregistrées.',
        ]);
    }

    public function roles(Request $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        $permissions = $adminSettingsService->permissions();
        $user = $request->user();
        $assignablePermissionNames = $user->hasRole(RoleEnum::SUPER_ADMIN->value)
            ? $permissions->pluck('name')->all()
            : $user->getAllPermissions()->pluck('name')->all();

        return response()->json([
            'roles' => $adminSettingsService->roles()->map(fn (Role $role): array => $this->rolePayload($role)),
            'permissions' => $permissions->map(fn (Permission $permission): array => [
                'encrypted_id' => $permission->encrypted_id,
                'name' => $permission->name,
            ]),
            'assignable_permission_names' => $assignablePermissionNames,
            'abilities' => [
                'create' => $request->user()->can('roles.create'),
                'update' => $request->user()->can('roles.update'),
                'delete' => $request->user()->can('roles.delete'),
                'assign_permissions' => $request->user()->can('roles.assign_permissions'),
            ],
        ]);
    }

    public function permissions(AdminSettingsService $adminSettingsService): JsonResponse
    {
        $roles = $adminSettingsService->roles();

        return response()->json([
            'permissions' => $adminSettingsService->permissions()->map(fn (Permission $permission): array => [
                'encrypted_id' => $permission->encrypted_id,
                'name' => $permission->name,
                'roles' => $roles
                    ->filter(fn (Role $role): bool => $role->permissions->contains('id', $permission->id))
                    ->pluck('name')
                    ->values(),
            ]),
        ]);
    }

    public function storeRole(RoleRequest $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        $role = $adminSettingsService->createRole($request->user(), $request->validated());

        return response()->json([
            'role' => $this->rolePayload($role),
            'message' => 'Le rôle a été créé.',
        ], 201);
    }

    public function updateRole(RoleRequest $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        $validated = $request->validated();
        $role = $adminSettingsService->updateRole(
            $request->user(),
            $validated['encrypted_id'],
            $validated,
        );

        return response()->json([
            'role' => $this->rolePayload($role),
            'message' => 'Le rôle a été mis à jour.',
        ]);
    }

    public function destroyRole(DeleteRoleRequest $request, AdminSettingsService $adminSettingsService): JsonResponse
    {
        $adminSettingsService->deleteRole($request->validated('encrypted_id'));

        return response()->json(['message' => 'Le rôle a été supprimé.']);
    }

    /**
     * @return array{encrypted_id: string, name: string, permissions: list<string>, is_system: bool, is_protected: bool}
     */
    private function rolePayload(Role $role): array
    {
        return [
            'encrypted_id' => $role->encrypted_id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
            'is_system' => RoleEnum::tryFrom($role->name) !== null,
            'is_protected' => $role->name === RoleEnum::SUPER_ADMIN->value,
        ];
    }

    /** @return array<string, mixed>|null */
    private function companyPayload(?CompanySetting $companySetting): ?array
    {
        if ($companySetting === null) {
            return null;
        }

        return array_merge($companySetting->makeHidden('id')->toArray(), [
            'logo_url' => $companySetting->logo ? Storage::disk('public')->url($companySetting->logo) : null,
        ]);
    }
}
