<?php

namespace App\Interfaces;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface GoodsReceiptManagementInterface
{
    public function paginateGoodsReceipts(array $filters, int $perPage): LengthAwarePaginator;

    public function goodsReceiptById(int $id): ?GoodsReceipt;

    public function lockGoodsReceiptById(int $id): ?GoodsReceipt;

    public function availablePurchaseOrders(string $search): Collection;

    public function purchaseOrderForReceipt(int $id, bool $lock = false): ?PurchaseOrder;

    public function purchaseOrderItemForOrder(int $orderId, int $itemId, bool $lock = false): ?PurchaseOrderItem;

    public function verifiedReceivedBaseQuantity(int $purchaseOrderItemId): string;

    public function createGoodsReceipt(array $attributes, array $items): GoodsReceipt;

    public function updateGoodsReceipt(GoodsReceipt $goodsReceipt, array $attributes, array $items): GoodsReceipt;

    public function saveGoodsReceipt(GoodsReceipt $goodsReceipt): GoodsReceipt;

    public function postGoodsReceiptItemToStock(GoodsReceiptItem $item, int $warehouseId, int $actorId, string $documentReference): void;
}
