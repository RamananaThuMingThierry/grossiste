<?php

namespace App\Repositories;

use App\Interfaces\CashRegisterManagementInterface;
use App\Models\CashRegister;
use App\Models\CashRegisterUser;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class CashRegisterManagementRepository implements CashRegisterManagementInterface
{
    public function paginate(string $search, ?bool $isActive, bool $trashed, int $perPage): LengthAwarePaginator
    {
        return CashRegister::query()->with('warehouse:id,code,name')
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->when($isActive !== null, fn (Builder $query) => $query->where('is_active', $isActive))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('warehouse', fn (Builder $warehouseQuery) => $warehouseQuery->where('name', 'like', "%{$search}%"));
            }))
            ->orderBy('name')->orderBy('id')->paginate($perPage);
    }

    public function warehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function create(array $attributes, User $actor): CashRegister
    {
        $attributes['created_by'] = $actor->id;

        return CashRegister::query()->create($attributes)->load('warehouse:id,code,name');
    }

    public function update(CashRegister $cashRegister, array $attributes): CashRegister
    {
        $cashRegister->fill($attributes)->save();

        return $cashRegister->refresh()->load('warehouse:id,code,name');
    }

    public function findByEncryptedId(string $encryptedId, bool $withTrashed = false): ?CashRegister
    {
        $query = CashRegister::query()->with('warehouse:id,code,name');
        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find((int) Crypt::decryptString($encryptedId));
    }

    public function delete(CashRegister $cashRegister): void
    {
        $cashRegister->delete();
    }

    public function restore(CashRegister $cashRegister): CashRegister
    {
        $cashRegister->restore();

        return $cashRegister->refresh()->load('warehouse:id,code,name');
    }

    public function activeUsers(): Collection
    {
        return User::query()->where('status', 'ACTIVE')->orderBy('name')->get();
    }

    public function activeUserIds(array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return User::query()->where('status', 'ACTIVE')->whereIn('id', $userIds)->pluck('id');
    }

    public function syncUsers(CashRegister $cashRegister, array $userIds, int $assignedBy): void
    {
        DB::transaction(function () use ($cashRegister, $userIds, $assignedBy): void {
            $assignments = CashRegisterUser::query()->where('cash_register_id', $cashRegister->id)->get()->keyBy('user_id');

            foreach ($userIds as $userId) {
                $assignment = $assignments->get($userId) ?? new CashRegisterUser([
                    'cash_register_id' => $cashRegister->id,
                    'user_id' => $userId,
                    'assigned_at' => now(),
                ]);
                $wasInactive = ! $assignment->exists || ! $assignment->is_active;
                $assignment->fill([
                    'is_active' => true,
                    'assigned_by' => $assignedBy,
                    'assigned_at' => $wasInactive ? now() : $assignment->assigned_at,
                ])->save();
            }

            $assignments->reject(fn (CashRegisterUser $assignment): bool => in_array((int) $assignment->user_id, $userIds, true))
                ->each(fn (CashRegisterUser $assignment) => $assignment->delete());
        });
    }
}
