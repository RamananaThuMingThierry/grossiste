<?php

namespace App\Interfaces;

use App\Models\AuditLog;

interface AuditLogInterface
{
    public function getAll(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc']);

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function getByKeys(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = []): ?AuditLog;

    public function create(array $data): ?AuditLog;

    public function delete(AuditLog $log): void;
}
