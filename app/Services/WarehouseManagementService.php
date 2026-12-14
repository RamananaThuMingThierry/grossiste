<?php

namespace App\Services;

use App\Interfaces\WarehouseManagementInterface;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class WarehouseManagementService
{
    public function __construct(private WarehouseManagementInterface $warehouseManagementRepository) {}

    public function warehouses(
        string $search,
        ?bool $isActive,
        bool $trashed,
        string $sortBy,
        string $sortDirection,
        int $perPage,
    ): LengthAwarePaginator {
        return $this->warehouseManagementRepository->paginateWarehouses(
            $search,
            $isActive,
            $trashed,
            $sortBy,
            $sortDirection,
            $perPage,
        );
    }

    /** @param array<string, mixed> $data */
    public function createWarehouse(User $actor, array $data): Warehouse
    {
        $this->ensureCodeIsAvailable($data['code']);
        $data['created_by'] = $actor->id;

        return $this->warehouseManagementRepository->createWarehouse($data);
    }

    /** @param array<string, mixed> $data */
    public function updateWarehouse(string $encryptedId, array $data): Warehouse
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId);
        $this->ensureCodeIsAvailable($data['code'], $warehouse->id);
        unset($data['encrypted_id']);

        return $this->warehouseManagementRepository->updateWarehouse($warehouse, $data);
    }

    public function deleteWarehouse(string $encryptedId): void
    {
        $this->warehouseManagementRepository->deleteWarehouse(
            $this->findWarehouseByEncryptedId($encryptedId),
        );
    }

    public function restoreWarehouse(string $encryptedId): Warehouse
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId, true);

        if (! $warehouse->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cet entrepôt n’est pas supprimé.',
            ]);
        }

        return $this->warehouseManagementRepository->restoreWarehouse($warehouse);
    }

    /** @return array{warehouse: Warehouse, users: Collection<int, User>} */
    public function warehouseDetails(string $encryptedId): array
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId);

        return [
            'warehouse' => $warehouse->loadCount('users'),
            'users' => $this->warehouseManagementRepository->assignedUsers($warehouse),
        ];
    }

    /**
     * @return array{warehouse: Warehouse, users: Collection<int, User>, assigned_user_ids: Collection<int, int>}
     */
    public function assignmentOptions(string $encryptedId): array
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId);
        $users = $this->warehouseManagementRepository->activeUsers();
        $activeAssignedIds = $this->warehouseManagementRepository
            ->activeAssignedUserIds($warehouse)
            ->map(fn (int $id): int => (int) $id)
            ->values();

        return [
            'warehouse' => $warehouse,
            'users' => $users,
            'assigned_user_ids' => $activeAssignedIds,
        ];
    }

    /** @param list<string> $encryptedUserIds */
    public function assignUsers(string $encryptedId, array $encryptedUserIds, User $actor): void
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId);
        $userIds = array_map(fn (string $userId): int => $this->decryptId($userId, 'user_encrypted_ids'), $encryptedUserIds);

        if (count(array_unique($userIds)) !== count($userIds)) {
            throw ValidationException::withMessages([
                'user_encrypted_ids' => 'Un utilisateur ne peut être sélectionné qu’une seule fois.',
            ]);
        }

        if ($this->warehouseManagementRepository->activeUserIds($userIds)->count() !== count($userIds)) {
            throw ValidationException::withMessages([
                'user_encrypted_ids' => 'La sélection contient un utilisateur inexistant ou inactif.',
            ]);
        }

        $this->warehouseManagementRepository->syncUsers($warehouse, $userIds, $actor->id);
    }

    public function removeUserFromWarehouse(string $encryptedId, string $encryptedUserId): void
    {
        $warehouse = $this->findWarehouseByEncryptedId($encryptedId);
        $userId = $this->decryptId($encryptedUserId, 'user_encrypted_id');

        if (! $this->warehouseManagementRepository->userIsAssigned($warehouse, $userId)) {
            throw ValidationException::withMessages([
                'user_encrypted_id' => 'Cet utilisateur n’est pas affecté à cet entrepôt.',
            ]);
        }

        $this->warehouseManagementRepository->removeUser($warehouse, $userId);
    }

    private function ensureCodeIsAvailable(string $code, ?int $ignoreWarehouseId = null): void
    {
        if ($this->warehouseManagementRepository->codeExists($code, $ignoreWarehouseId)) {
            throw ValidationException::withMessages([
                'code' => 'Ce code d’entrepôt est déjà utilisé.',
            ]);
        }
    }

    private function findWarehouseByEncryptedId(string $encryptedId, bool $withTrashed = false): Warehouse
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->warehouseManagementRepository->warehouseById($id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'L’entrepôt sélectionné est introuvable.',
            ]);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $field => 'L’identifiant sélectionné est invalide.',
            ]);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([
                $field => 'L’identifiant sélectionné est invalide.',
            ]);
        }

        return (int) $id;
    }
}
