<?php

namespace App\Interfaces;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Stock;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SupplierReturnManagementInterface
{
    public function paginateReturns(array $filters, int $perPage): LengthAwarePaginator;

    public function returnById(int $id): ?SupplierReturn;

    public function lockReturnById(int $id): ?SupplierReturn;

    public function verifiedGoodsReceipts(): Collection;

    public function goodsReceiptForReturn(int $id, bool $lock = false): ?GoodsReceipt;

    public function goodsReceiptItemForReturn(int $receiptId, int $itemId, bool $lock = false): ?GoodsReceiptItem;

    public function verifiedReturnedBaseQuantity(int $receiptItemId): string;

    public function createReturn(array $attributes, array $items): SupplierReturn;

    public function updateReturn(SupplierReturn $supplierReturn, array $attributes, array $items): SupplierReturn;

    public function saveReturn(SupplierReturn $supplierReturn): SupplierReturn;

    public function lockStockForReturn(int $productId, int $warehouseId): ?Stock;

    public function postReturnItemToStock(SupplierReturnItem $item, Stock $stock, int $actorId, string $documentReference): void;
}
