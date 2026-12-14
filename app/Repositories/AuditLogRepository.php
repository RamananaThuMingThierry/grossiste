<?php

namespace App\Repositories;

use App\Interfaces\AuditLogInterface;
use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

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

    public function paginateActivityLogs(array $filters, int $perPage): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('user')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['action', 'entity_type', 'method', 'route', 'message'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                    $query->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('matricule', 'like', "%{$search}%");
                    });
                });
            })
            ->when($filters['color'] ?? null, fn (Builder $query, string $color) => $query->where('color', $color))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
