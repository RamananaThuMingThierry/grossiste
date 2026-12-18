<?php

namespace App\Services;

use App\Enums\GoodsReceiptStatus;
use App\Interfaces\GoodsReceiptManagementInterface;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class GoodsReceiptManagementService
{
    public function __construct(private GoodsReceiptManagementInterface $goodsReceiptRepository) {}

    public function goodsReceipts(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->goodsReceiptRepository->paginateGoodsReceipts($filters, $perPage);
    }

    public function goodsReceipt(string $encryptedId): GoodsReceipt
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->goodsReceiptRepository->goodsReceiptById($id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'La réception sélectionnée est introuvable.']);
    }

    public function availablePurchaseOrders(string $search): Collection
    {
        return $this->goodsReceiptRepository->availablePurchaseOrders($search)
            ->map(function (PurchaseOrder $order): array {
                $items = $order->items->map(function (PurchaseOrderItem $item): ?array {
                    $conversionFactor = (float) $item->conversion_factor;
                    $orderedBaseQuantity = (float) ($item->base_quantity ?? ((float) $item->document_quantity * $conversionFactor));
                    $receivedBaseQuantity = (float) $item->goodsReceiptItems->sum(fn ($receiptItem): float => (float) $receiptItem->base_quantity);
                    $remainingBaseQuantity = max(0, $orderedBaseQuantity - $receivedBaseQuantity);

                    if ($remainingBaseQuantity <= 0 || $item->product_id === null || $conversionFactor <= 0) {
                        return null;
                    }

                    return [
                        'encrypted_id' => $item->encrypted_id,
                        'product_name' => $item->product_name ?? $item->product?->name ?? $item->description,
                        'item_reference' => $item->item_reference,
                        'document_unit' => $item->document_unit,
                        'conversion_factor' => $item->conversion_factor,
                        'ordered_quantity' => $item->document_quantity,
                        'remaining_quantity' => number_format($remainingBaseQuantity / $conversionFactor, 6, '.', ''),
                        'remaining_base_quantity' => number_format($remainingBaseQuantity, 6, '.', ''),
                        'unit_cost' => $item->document_unit_cost,
                    ];
                })->filter()->values();

                if ($items->isEmpty()) {
                    return [];
                }

                return [
                    'encrypted_id' => $order->encrypted_id,
                    'reference' => $order->reference,
                    'order_date' => $order->order_date?->toDateString(),
                    'supplier' => $order->supplier?->name,
                    'warehouse' => $order->warehouse?->name,
                    'currency' => $order->currency,
                    'items' => $items,
                ];
            })
            ->filter()
            ->values();
    }

    public function create(array $data, User $actor): GoodsReceipt
    {
        $order = $this->findValidatedOrder($data['purchase_order_encrypted_id']);
        $items = $this->prepareItems($order, $data['items']);

        return $this->goodsReceiptRepository->createGoodsReceipt([
            'reference' => 'GR-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'purchase_order_id' => $order->id,
            'supplier_id' => $order->supplier_id,
            'warehouse_id' => $order->warehouse_id,
            'delivery_note_reference' => $data['delivery_note_reference'] ?? null,
            'receipt_date' => $data['receipt_date'],
            'status' => GoodsReceiptStatus::DRAFT,
            'observations' => $data['observations'] ?? null,
            'recorded_by' => $actor->id,
        ], $items);
    }

    public function update(string $encryptedId, array $data): GoodsReceipt
    {
        $goodsReceipt = $this->goodsReceipt($encryptedId);

        return DB::transaction(function () use ($goodsReceipt, $data): GoodsReceipt {
            $lockedReceipt = $this->goodsReceiptRepository->lockGoodsReceiptById((int) $goodsReceipt->id);

            if ($lockedReceipt === null || $lockedReceipt->status !== GoodsReceiptStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seule une réception en brouillon peut être modifiée.']);
            }

            $order = $this->findValidatedOrder($data['purchase_order_encrypted_id'], true);
            $items = $this->prepareItems($order, $data['items']);

            return $this->goodsReceiptRepository->updateGoodsReceipt($lockedReceipt, [
                'purchase_order_id' => $order->id,
                'supplier_id' => $order->supplier_id,
                'warehouse_id' => $order->warehouse_id,
                'delivery_note_reference' => $data['delivery_note_reference'] ?? null,
                'receipt_date' => $data['receipt_date'],
                'observations' => $data['observations'] ?? null,
            ], $items);
        });
    }

    public function verify(string $encryptedId, User $actor): GoodsReceipt
    {
        $goodsReceipt = $this->goodsReceipt($encryptedId);

        return DB::transaction(function () use ($goodsReceipt, $actor): GoodsReceipt {
            $lockedReceipt = $this->goodsReceiptRepository->lockGoodsReceiptById((int) $goodsReceipt->id);

            if ($lockedReceipt === null || $lockedReceipt->status !== GoodsReceiptStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seule une réception en brouillon peut être vérifiée.']);
            }

            $order = $this->goodsReceiptRepository->purchaseOrderForReceipt((int) $lockedReceipt->purchase_order_id, true);

            if ($order === null) {
                throw ValidationException::withMessages(['purchase_order' => 'Le bon de commande associé n’est plus disponible.']);
            }

            foreach ($lockedReceipt->items as $receiptItem) {
                $orderItem = $this->goodsReceiptRepository->purchaseOrderItemForOrder(
                    (int) $order->id,
                    (int) $receiptItem->purchase_order_item_id,
                    true,
                );

                if ($orderItem === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne du bon de commande n’est plus disponible.']);
                }

                $orderedBaseQuantity = (float) ($orderItem->base_quantity ?? ((float) $orderItem->document_quantity * (float) $orderItem->conversion_factor));
                $receivedBaseQuantity = (float) $this->goodsReceiptRepository->verifiedReceivedBaseQuantity((int) $orderItem->id);

                if ($receivedBaseQuantity + (float) $receiptItem->base_quantity > $orderedBaseQuantity + 0.000001) {
                    throw ValidationException::withMessages(['items' => 'La quantité reçue dépasse le reste à réceptionner du bon de commande.']);
                }

                $this->goodsReceiptRepository->postGoodsReceiptItemToStock(
                    $receiptItem,
                    (int) $lockedReceipt->warehouse_id,
                    (int) $actor->id,
                    $lockedReceipt->reference,
                );
            }

            $lockedReceipt->status = GoodsReceiptStatus::VERIFIED;
            $lockedReceipt->verified_by = $actor->id;
            $lockedReceipt->verified_at = now();

            return $this->goodsReceiptRepository->saveGoodsReceipt($lockedReceipt);
        });
    }

    public function cancel(string $encryptedId): GoodsReceipt
    {
        $goodsReceipt = $this->goodsReceipt($encryptedId);

        return DB::transaction(function () use ($goodsReceipt): GoodsReceipt {
            $lockedReceipt = $this->goodsReceiptRepository->lockGoodsReceiptById((int) $goodsReceipt->id);

            if ($lockedReceipt === null || $lockedReceipt->status !== GoodsReceiptStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seule une réception en brouillon peut être annulée.']);
            }

            $lockedReceipt->status = GoodsReceiptStatus::CANCELLED;

            return $this->goodsReceiptRepository->saveGoodsReceipt($lockedReceipt);
        });
    }

    private function findValidatedOrder(string $encryptedId, bool $lock = false): PurchaseOrder
    {
        $orderId = $this->decryptId($encryptedId, 'purchase_order_encrypted_id');

        return $this->goodsReceiptRepository->purchaseOrderForReceipt($orderId, $lock)
            ?? throw ValidationException::withMessages(['purchase_order_encrypted_id' => 'Sélectionnez un bon de commande validé.']);
    }

    private function prepareItems(PurchaseOrder $order, array $items): array
    {
        $preparedItems = [];
        $seenItems = [];

        foreach ($items as $index => $itemData) {
            $field = "items.{$index}.purchase_order_item_encrypted_id";
            $purchaseOrderItemId = $this->decryptId($itemData['purchase_order_item_encrypted_id'], $field);

            if (isset($seenItems[$purchaseOrderItemId])) {
                throw ValidationException::withMessages([$field => 'Une ligne du bon de commande ne peut apparaître qu’une seule fois.']);
            }
            $seenItems[$purchaseOrderItemId] = true;

            $purchaseOrderItem = $this->goodsReceiptRepository->purchaseOrderItemForOrder((int) $order->id, $purchaseOrderItemId);
            $conversionFactor = (float) ($purchaseOrderItem?->conversion_factor ?? 0);

            if ($purchaseOrderItem === null || $purchaseOrderItem->product_id === null || $conversionFactor <= 0) {
                throw ValidationException::withMessages([$field => 'La ligne choisie ne correspond pas à un produit réceptionnable de ce bon de commande.']);
            }

            $orderedBaseQuantity = (float) ($purchaseOrderItem->base_quantity ?? ((float) $purchaseOrderItem->document_quantity * $conversionFactor));
            $receivedBaseQuantity = (float) $this->goodsReceiptRepository->verifiedReceivedBaseQuantity((int) $purchaseOrderItem->id);
            $remainingBaseQuantity = max(0, $orderedBaseQuantity - $receivedBaseQuantity);
            $observedQuantity = (float) $itemData['observed_quantity'];
            $damagedQuantity = (float) ($itemData['damaged_quantity'] ?? 0);
            $baseQuantity = $observedQuantity * $conversionFactor;

            if ($observedQuantity <= 0 || $damagedQuantity > $observedQuantity || $baseQuantity > $remainingBaseQuantity + 0.000001) {
                throw ValidationException::withMessages(["items.{$index}.observed_quantity" => 'La quantité comptée ou endommagée dépasse la quantité restante à réceptionner.']);
            }

            $preparedItems[] = [
                'purchase_order_item_id' => $purchaseOrderItem->id,
                'product_id' => $purchaseOrderItem->product_id,
                'product_unit_id' => $purchaseOrderItem->product_unit_id,
                'item_reference' => $purchaseOrderItem->item_reference,
                'product_name' => $purchaseOrderItem->product_name ?? $purchaseOrderItem->product?->name,
                'description' => $purchaseOrderItem->description ?? $purchaseOrderItem->product_name ?? $purchaseOrderItem->product?->name ?? 'Produit',
                'document_unit' => $purchaseOrderItem->document_unit,
                'conversion_factor' => $purchaseOrderItem->conversion_factor,
                'ordered_quantity' => $purchaseOrderItem->document_quantity,
                'document_quantity' => $itemData['document_quantity'],
                'observed_quantity' => $itemData['observed_quantity'],
                'damaged_quantity' => $itemData['damaged_quantity'] ?? 0,
                'base_quantity' => number_format($baseQuantity, 6, '.', ''),
                'damaged_base_quantity' => number_format($damagedQuantity * $conversionFactor, 6, '.', ''),
                'unit_cost' => $itemData['unit_cost'] ?? $purchaseOrderItem->document_unit_cost,
                'observations' => $itemData['observations'] ?? null,
            ];
        }

        return $preparedItems;
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
