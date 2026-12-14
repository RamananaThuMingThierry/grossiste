<?php

namespace App\Interfaces;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserManagementInterface
{
    public function paginateUsers(
        string $search,
        bool $trashed,
        ?string $status,
        string $sortBy,
        string $sortDirection,
        int $perPage = 10,
    ): LengthAwarePaginator;

    public function matriculeExists(string $matricule, ?int $ignoreUserId = null): bool;

    public function emailExists(string $email, ?int $ignoreUserId = null): bool;

    public function userById(int $id, bool $withTrashed = false): ?User;

    /** @param array<string, mixed> $attributes
     * @param  list<string>  $roleNames
     */
    public function createUser(array $attributes, array $roleNames): User;

    /** @param array<string, mixed> $attributes
     * @param  list<string>  $roleNames
     */
    public function updateUser(User $user, array $attributes, array $roleNames): User;

    public function deleteUser(User $user): void;

    public function restoreUser(User $user): User;

    /** @return Collection<int, Role> */
    public function roles(): Collection;
}
