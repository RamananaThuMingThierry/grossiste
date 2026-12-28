<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function store(LoginRequest $request, AuthService $authService, AuditLogService $auditLogService): JsonResponse
    {
        $validated = $request->validated();
        try {
            $user = $authService->authenticate($validated['matricule'], $validated['password']);
        } catch (ValidationException $exception) {
            $auditLogService->logWarning(
                $request,
                'auth.login_failed',
                'Échec de connexion.',
                null,
                null,
                null,
                422,
            );

            throw $exception;
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $auditLogService->logSuccess(
            $request,
            'auth.login',
            'Connexion réussie.',
            $user,
            $user::class,
            $user->id,
            200,
        );

        return response()->json([
            'user' => [
                'encrypted_id' => $user->encrypted_id,
                'name' => $user->name,
                'matricule' => $user->matricule,
                'roles' => $user->roles->pluck('name')->values(),
            ],
        ]);
    }

    public function destroy(Request $request, AuditLogService $auditLogService): Response
    {
        $user = $request->user();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $auditLogService->logSuccess(
            $request,
            'auth.logout',
            'Déconnexion réussie.',
            $user,
            $user !== null ? $user::class : null,
            $user?->id,
            204,
        );

        return response()->noContent();
    }
}
