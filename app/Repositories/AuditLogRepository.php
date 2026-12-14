<?php

namespace App\Repositories;

use App\Interfaces\AuditLogInterface;
use App\Models\AuditLog;

class AuditLogRepository extends BaseRepository implements AuditLogInterface
{
    public function getAll(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = [], ?int $paginate = null, array $orderBy = ['id' => 'desc'])
    {
        $fields = $this->withRequiredColumns($fields);

        $query = AuditLog::query();

        $query = $this->applyFilter($query, $keys, $values);
        $query = $this->applyRelation($query, $relations);
        $query = $this->applyOrderBy($query, $orderBy);

        return $paginate ? $query->paginate($paginate, $fields) : $query->get($fields);
    }

    public function getById(int|string|null $id, array $fields = ['*'], array $relations = []): ?AuditLog
    {
        $fields = $this->withRequiredColumns($fields);

        $query = AuditLog::query();
        $query = $this->applyRelation($query, $relations);

        return $query->findOrFail($id, $fields);
    }

    public function getByKeys(string|array|null $keys, mixed $values, array $fields = ['*'], array $relations = []): ?AuditLog
    {
        $fields = $this->withRequiredColumns($fields);

        $query = AuditLog::query();
        $query = $this->applyRelation($query, $relations);
        $query = $this->applyFilter($query, $keys, $values);

        return $query->first($fields);
    }

    public function create(array $data): ?AuditLog
    {
        return AuditLog::create($data);
    }

    public function delete(AuditLog $log): void
    {
        $log->delete();
    }
}
