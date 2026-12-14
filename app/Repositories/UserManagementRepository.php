<?php

namespace App\Repositories;

use App\Interfaces\UserManagementInterface;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UserManagementRepository implements UserManagementInterface
{
    public function paginateUsers(
        string $search,
        bool $trashed,
        ?string $status,
        string $sortBy,
        string $sortDirection,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $query = User::query()
            ->with('roles')
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('matricule', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            });

        if ($sortBy === 'roles') {
            $query->withMin('roles as role_sort_name', 'name')
                ->orderBy('role_sort_name', $sortDirection);
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }

        return $query->orderBy('id')->paginate($perPage);
    }

    public function matriculeExists(string $matricule, ?int $ignoreUserId = null): bool
    {
        return User::withTrashed()
            ->where('matricule', $matricule)
            ->when($ignoreUserId !== null, fn (Builder $query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();
    }

    public function emailExists(string $email, ?int $ignoreUserId = null): bool
    {
        return User::withTrashed()
            ->where('email', $email)
            ->when($ignoreUserId !== null, fn (Builder $query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();
    }

    public function userById(int $id, bool $withTrashed = false): ?User
    {
        $query = User::query()->with('roles');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function createUser(array $attributes, array $roleNames): User
    {
        $user = User::query()->create($attributes);
        $user->syncRoles($roleNames);

        return $user->load('roles');
    }

    public function updateUser(User $user, array $attributes, array $roleNames): User
    {
        $user->fill($attributes)->save();
        $user->syncRoles($roleNames);

        return $user->refresh()->load('roles');
    }

    public function deleteUser(User $user): void
    {
        $user->delete();
    }

    public function restoreUser(User $user): User
    {
        $user->restore();

        return $user->refresh()->load('roles');
    }

    public function roles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();
    }
}
