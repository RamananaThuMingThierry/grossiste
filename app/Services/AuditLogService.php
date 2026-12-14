<?php

namespace App\Services;

use App\Interfaces\AuditLogInterface;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Throwable;

class AuditLogService
{
    public function __construct(private AuditLogInterface $AuditLogRepository) {}

    public function getAllAuditLogs(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc'])
    {
        return $this->AuditLogRepository->getAll($keys, $values, $fields, $relations, $paginate, $orderBy);
    }

    /** @param array{search?: string|null, color?: string|null, date_from?: string|null, date_to?: string|null} $filters */
    public function paginateActivityLogs(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->AuditLogRepository->paginateActivityLogs($filters, $perPage);
    }

    public function getByIdAuditLog(int|string|null $id, array $fields = ['*'], array $relations = [])
    {
        return $this->AuditLogRepository->getById($id, $fields, $relations);
    }

    public function getByKeysAuditLog(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [])
    {
        return $this->AuditLogRepository->getByKeys($keys, $values, $fields, $relations);
    }

    public function createAuditLog(array $data)
    {
        return $this->AuditLogRepository->create($data);
    }

    public function logRequestActivity(Request $request, string $action, string $color, string $message, ?User $user = null, ?string $entityType = null, ?int $entityId = null, ?int $statusCode = null, array $metadata = []): void
    {
        try {
            $this->createAuditLog([
                'user_id' => $user?->id,
                'action' => $action,
                'color' => $color,
                'entity_type' => $entityType ?? User::class,
                'entity_id' => $entityId ?? $user?->id,
                'method' => $request->method(),
                'route' => $request->path(),
                'status_code' => $statusCode,
                'message' => $message,
                'metadata' => array_filter([
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    ...$metadata,
                ], fn ($value) => $value !== null),
            ]);
        } catch (Throwable $e) {
            // Le logging ne doit jamais casser le flux principal.
        }
    }

    public function logSuccess(Request $request, string $action, string $message, ?User $user = null, ?string $entityType = null, ?int $entityId = null, ?int $statusCode = null, array $metadata = []
    ): void {
        $this->logRequestActivity($request, $action, 'success', $message, $user, $entityType, $entityId, $statusCode, $metadata);
    }

    public function logWarning(Request $request, string $action, string $message, ?User $user = null, ?string $entityType = null, ?int $entityId = null, ?int $statusCode = null, array $metadata = []
    ): void {
        $this->logRequestActivity($request, $action, 'warning', $message, $user, $entityType, $entityId, $statusCode, $metadata);
    }

    public function logInfo(Request $request, string $action, string $message, ?User $user = null, ?string $entityType = null, ?int $entityId = null, ?int $statusCode = null, array $metadata = []
    ): void {
        $this->logRequestActivity($request, $action, 'info', $message, $user, $entityType, $entityId, $statusCode, $metadata);
    }

    public function logError(Request $request, string $action, string $message, Throwable $exception, ?User $user = null, ?string $entityType = null, ?int $entityId = null, ?int $statusCode = null, array $metadata = []
    ): void {
        $this->logRequestActivity(
            $request,
            $action,
            'danger',
            $message,
            $user,
            $entityType,
            $entityId,
            $statusCode ?? 500,
            [
                ...$metadata,
                'exception' => get_class($exception),
                'error' => $exception->getMessage(),
            ]
        );
    }

    public function deleteAuditLog(AuditLog $AuditLog)
    {
        $this->AuditLogRepository->delete($AuditLog);
    }
}
