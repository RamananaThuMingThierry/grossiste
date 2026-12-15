<?php

namespace App\Interfaces;

use App\Models\Packaging;
use App\Models\PackagingInventory;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingInventoryManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateInventories(array $filters, int $perPage): LengthAwarePaginator;

    public function activeWarehouseById(int $warehouseId): ?Warehouse;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;

    /** @return Collection<int, Packaging> */
    public function activePackagingSnapshot(int $warehouseId): Collection;

    public function inventoryById(int $inventoryId): ?PackagingInventory;

    /** @param list<array{packaging_id: int, condition: string, expected_quantity: int, unit_cost: string}> $items */
    public function createInventory(array $attributes, array $items): PackagingInventory;

    public function startInventory(PackagingInventory $inventory): PackagingInventory;

    /** @param list<array{item_id: int, counted_quantity: int, notes: ?string}> $items */
    public function saveItemCounts(PackagingInventory $inventory, array $items, int $actorId): PackagingInventory;

    public function submitInventory(PackagingInventory $inventory): PackagingInventory;

    public function validateInventory(PackagingInventory $inventory, int $actorId): PackagingInventory;

    public function cancelInventory(PackagingInventory $inventory, string $reason, int $actorId): PackagingInventory;
}
