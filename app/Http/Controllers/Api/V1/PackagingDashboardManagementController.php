<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackagingDashboardManagement\PackagingDashboardIndexRequest;
use App\Services\PackagingDashboardManagementService;
use Illuminate\Http\JsonResponse;

class PackagingDashboardManagementController extends Controller
{
    public function index(
        PackagingDashboardIndexRequest $request,
        PackagingDashboardManagementService $service,
    ): JsonResponse {
        return response()->json($service->dashboard($request->validated('warehouse_encrypted_id')));
    }
}
