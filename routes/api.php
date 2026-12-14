<?php

use App\Http\Controllers\Api\V1\AdminSettingsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->prefix('admin/settings')->group(function (): void {
    Route::get('/company', [AdminSettingsController::class, 'showCompany'])
        ->middleware('permission:company.view');
    Route::put('/company', [AdminSettingsController::class, 'updateCompany'])
        ->middleware('permission:company.update');

    Route::get('/roles', [AdminSettingsController::class, 'roles'])
        ->middleware('permission:roles.view');
    Route::post('/roles', [AdminSettingsController::class, 'storeRole'])
        ->middleware('permission:roles.create');
    Route::put('/roles', [AdminSettingsController::class, 'updateRole'])
        ->middleware('permission:roles.update');
    Route::delete('/roles', [AdminSettingsController::class, 'destroyRole'])
        ->middleware('permission:roles.delete');

    Route::get('/permissions', [AdminSettingsController::class, 'permissions'])
        ->middleware('permission:permissions.view');
});

Route::middleware('auth:sanctum')->prefix('admin/users')->group(function (): void {
    Route::get('/', [UserManagementController::class, 'index'])->middleware('permission:users.view');
    Route::post('/', [UserManagementController::class, 'store'])->middleware('permission:users.create');
    Route::put('/', [UserManagementController::class, 'update'])->middleware('permission:users.update');
    Route::delete('/', [UserManagementController::class, 'destroy'])->middleware('permission:users.delete');
    Route::post('/restore', [UserManagementController::class, 'restore'])->middleware('permission:users.restore');
});
