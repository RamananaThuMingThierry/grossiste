<?php

namespace App\Interfaces;

use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DeliveryNoteManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateDeliveryNotes(array $filters, int $perPage): LengthAwarePaginator;

    public function deliveryNoteById(int $id): ?DeliveryNote;

    public function lockDeliveryNoteById(int $id): ?DeliveryNote;

    public function activeCustomerById(int $id): ?Customer;

    public function activeWarehouseById(int $id): ?Warehouse;

    public function activeProductById(int $id): ?Product;

    public function activeProductUnit(int $productId, int $unitId): ?ProductUnit;

    public function activeCustomers(): Collection;

    public function activeWarehouses(): Collection;

    public function searchActiveProducts(string $search): Collection;

    public function referenceExists(string $reference): bool;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function createDeliveryNote(array $attributes, array $items): DeliveryNote;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function updateDeliveryNote(DeliveryNote $deliveryNote, array $attributes, array $items): DeliveryNote;

    /** @param array<string, mixed> $attributes */
    public function updateDeliveryNoteStatus(DeliveryNote $deliveryNote, array $attributes): DeliveryNote;
}
