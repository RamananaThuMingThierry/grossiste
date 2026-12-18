<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseDashboardManagement\PurchaseDashboardIndexRequest;
use App\Services\PurchaseDashboardManagementService;
use Illuminate\Http\JsonResponse;

class PurchaseDashboardManagementController extends Controller
{
    public function index(PurchaseDashboardIndexRequest $request, PurchaseDashboardManagementService $service): JsonResponse
    {
        return response()->json($service->dashboard($request->validated()));
    }
}
