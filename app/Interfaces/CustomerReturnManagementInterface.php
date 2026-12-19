<?php

namespace App\Interfaces;

use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CustomerReturnManagementInterface
{
    public function paginateReturns(array $filters, int $perPage): LengthAwarePaginator;

    public function returnById(int $id): ?CustomerReturn;

    public function lockReturnById(int $id): ?CustomerReturn;

    public function validatedDeliveryNotes(): Collection;

    public function deliveryNoteForReturn(int $id, bool $lock = false): ?DeliveryNote;

    public function deliveryNoteItemForReturn(int $noteId, int $itemId, bool $lock = false): ?DeliveryNoteItem;

    public function returnedQuantity(int $itemId): string;

    public function createReturn(array $attributes, array $items): CustomerReturn;

    public function updateReturn(CustomerReturn $customerReturn, array $attributes, array $items): CustomerReturn;

    public function saveReturn(CustomerReturn $customerReturn): CustomerReturn;

    public function lockStockForReturn(int $productId, int $warehouseId): ?Stock;

    public function postReturnItemToStock(CustomerReturnItem $item, DeliveryNoteItem $sourceItem, Stock $stock, int $actorId, string $reference): void;
}
