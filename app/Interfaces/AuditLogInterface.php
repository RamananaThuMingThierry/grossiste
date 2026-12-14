<?php

namespace App\Interfaces;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditLogInterface
{
    public function getAll(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc']);

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function getByKeys(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function create(array $data): ?AuditLog;

    public function delete(AuditLog $log): void;

    /** @param array{search?: string|null, color?: string|null, date_from?: string|null, date_to?: string|null} $filters */
    public function paginateActivityLogs(array $filters, int $perPage): LengthAwarePaginator;
}
