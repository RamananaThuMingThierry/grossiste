<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditLogIndexRequest;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request, AuditLogService $auditLogService): JsonResponse
    {
        $filters = $request->validated();
        $logs = $auditLogService->paginateActivityLogs($filters, (int) ($filters['per_page'] ?? 10));

        return response()->json([
            'data' => $logs->getCollection()->map(fn ($log): array => [
                'encrypted_id' => $log->encrypted_id,
                'user' => $log->user ? ['name' => $log->user->name, 'matricule' => $log->user->matricule] : null,
                'action' => $log->action,
                'color' => $log->color,
                'entity_type' => $log->entity_type ? class_basename($log->entity_type) : null,
                'method' => $log->method,
                'route' => $log->route,
                'status_code' => $log->status_code,
                'message' => $log->message,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $logs->currentPage(), 'last_page' => $logs->lastPage(), 'per_page' => $logs->perPage(), 'total' => $logs->total()],
            'filters' => ['colors' => ['success', 'primary', 'info', 'warning', 'danger']],
        ]);
    }
}
