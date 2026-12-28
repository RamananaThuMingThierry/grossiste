<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountProfileRequest;
use App\Models\User;
use App\Services\AccountProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AccountProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function update(AccountProfileRequest $request, AccountProfileService $service): JsonResponse
    {
        $user = $service->update($request->user(), $request->validated());

        return response()->json(['user' => $this->userPayload($user), 'message' => 'Votre compte a été mis à jour.']);
    }

    /** @return array<string, mixed> */
    private function userPayload(User $user): array
    {
        return [
            'encrypted_id' => $user->encrypted_id,
            'name' => $user->name,
            'matricule' => $user->matricule,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar ? Storage::disk('public')->url($user->avatar) : null,
            'status' => $user->status,
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'roles' => $user->roles->pluck('name')->values(),
            'warehouses' => $user->warehouses()
                ->wherePivot('is_active', true)
                ->orderBy('warehouses.name')
                ->get(['warehouses.code', 'warehouses.name'])
                ->map(fn ($warehouse): array => [
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                    'is_default' => (bool) $warehouse->pivot->is_default,
                ])
                ->values(),
        ];
    }
}
