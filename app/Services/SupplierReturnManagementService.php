<?php

namespace App\Services;

use App\Enums\SupplierReturnStatus;
use App\Interfaces\SupplierReturnManagementInterface;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierReturnManagementService
{
    public function __construct(private SupplierReturnManagementInterface $supplierReturnRepository) {}

    public function returns(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->supplierReturnRepository->paginateReturns($filters, $perPage);
    }

    public function supplierReturn(string $encryptedId): SupplierReturn
    {
        $return = $this->supplierReturnRepository->returnById($this->decryptId($encryptedId));

        return $return ?? throw ValidationException::withMessages(['encrypted_id' => 'Le retour sélectionné est introuvable.']);
    }

    public function options(): Collection
    {
        return $this->supplierReturnRepository->verifiedGoodsReceipts()
            ->map(function (GoodsReceipt $receipt): array {
                $items = $receipt->items->map(function (GoodsReceiptItem $item): ?array {
                    $conversionFactor = (float) ($item->conversion_factor ?: 1);
                    $receivedBaseQuantity = max(0, (float) ($item->base_quantity ?? ((float) $item->observed_quantity * $conversionFactor))
                        - (float) ($item->damaged_base_quantity ?? 0));
                    $returnedBaseQuantity = (float) $item->supplierReturnItems->sum('base_quantity');
                    $remainingBaseQuantity = max(0, $receivedBaseQuantity - $returnedBaseQuantity);

                    if ($item->product_id === null || $conversionFactor <= 0 || $remainingBaseQuantity <= 0) {
                        return null;
                    }

                    return [
                        'goods_receipt_item_encrypted_id' => $item->encrypted_id,
                        'product_name' => $item->product_name ?? $item->product?->name ?? $item->description,
                        'item_reference' => $item->item_reference,
                        'description' => $item->description,
                        'document_unit' => $item->document_unit ?? $item->productUnit?->unit?->name,
                        'conversion_factor' => $item->conversion_factor ?: '1.000000',
                        'received_quantity' => $item->observed_quantity,
                        'remaining_quantity' => number_format($remainingBaseQuantity / $conversionFactor, 6, '.', ''),
                        'remaining_base_quantity' => number_format($remainingBaseQuantity, 6, '.', ''),
                        'unit_cost' => $item->unit_cost ?? '0.00',
                    ];
                })->filter()->values();

                if ($items->isEmpty()) {
                    return [];
                }

                return [
                    'encrypted_id' => $receipt->encrypted_id,
                    'reference' => $receipt->reference,
                    'supplier' => $receipt->supplier?->name,
                    'warehouse' => $receipt->warehouse?->name,
                    'currency' => $receipt->purchaseOrder?->currency,
                    'items' => $items,
                ];
            })
            ->filter()
            ->values();
    }

    public function create(array $data, User $actor): SupplierReturn
    {
        $receipt = $this->findVerifiedReceipt($data['goods_receipt_encrypted_id']);
        $items = $this->prepareItems($receipt, $data['items']);

        return $this->supplierReturnRepository->createReturn([
            'reference' => 'SRET-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'supplier_id' => $receipt->supplier_id,
            'goods_receipt_id' => $receipt->id,
            'warehouse_id' => $receipt->warehouse_id,
            'return_date' => $data['return_date'],
            'status' => SupplierReturnStatus::Draft,
            'reason' => $data['reason'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
        ], $items);
    }

    public function update(string $encryptedId, array $data): SupplierReturn
    {
        $return = $this->supplierReturn($encryptedId);

        return DB::transaction(function () use ($return, $data): SupplierReturn {
            $lockedReturn = $this->supplierReturnRepository->lockReturnById((int) $return->id);

            if ($lockedReturn === null || $lockedReturn->status !== SupplierReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour en brouillon peut être modifié.']);
            }

            if ($lockedReturn->goods_receipt_id === null) {
                throw ValidationException::withMessages(['goods_receipt_encrypted_id' => 'Ce retour ne dispose pas de réception associée.']);
            }

            $receipt = $this->findVerifiedReceiptById((int) $lockedReturn->goods_receipt_id);
            $items = $this->prepareItems($receipt, $data['items']);

            return $this->supplierReturnRepository->updateReturn($lockedReturn, [
                'return_date' => $data['return_date'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
            ], $items);
        });
    }

    public function verify(string $encryptedId, User $actor): SupplierReturn
    {
        $return = $this->supplierReturn($encryptedId);

        return DB::transaction(function () use ($return, $actor): SupplierReturn {
            $lockedReturn = $this->supplierReturnRepository->lockReturnById((int) $return->id);

            if ($lockedReturn === null || $lockedReturn->status !== SupplierReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour en brouillon peut être vérifié.']);
            }

            $receipt = $this->findVerifiedReceiptById((int) $lockedReturn->goods_receipt_id, true);
            $lockedReturn->load('items');

            if ($lockedReturn->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Ajoutez au moins un produit avant de vérifier le retour.']);
            }

            foreach ($lockedReturn->items as $item) {
                $receiptItem = $this->supplierReturnRepository->goodsReceiptItemForReturn(
                    (int) $receipt->id,
                    (int) $item->goods_receipt_item_id,
                    true,
                );

                if ($receiptItem === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne de retour ne correspond plus à la réception fournisseur.']);
                }

                $this->assertAvailableQuantity($receiptItem, (float) $item->document_quantity);
                $stock = $this->supplierReturnRepository->lockStockForReturn((int) $item->product_id, (int) $lockedReturn->warehouse_id);
                $baseQuantity = (float) $item->base_quantity;

                if ($stock === null || (float) $stock->quantity + 0.000001 < $baseQuantity) {
                    throw ValidationException::withMessages(['items' => "Le stock disponible de {$item->product_name} est insuffisant pour vérifier le retour."]);
                }

                $this->supplierReturnRepository->postReturnItemToStock($item, $stock, (int) $actor->id, $lockedReturn->reference);
            }

            $lockedReturn->status = SupplierReturnStatus::Verified;
            $lockedReturn->verified_by = $actor->id;
            $lockedReturn->verified_at = now();

            return $this->supplierReturnRepository->saveReturn($lockedReturn);
        });
    }

    public function cancel(string $encryptedId): SupplierReturn
    {
        $return = $this->supplierReturn($encryptedId);

        return DB::transaction(function () use ($return): SupplierReturn {
            $lockedReturn = $this->supplierReturnRepository->lockReturnById((int) $return->id);

            if ($lockedReturn === null || $lockedReturn->status !== SupplierReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour en brouillon peut être annulé.']);
            }

            $lockedReturn->status = SupplierReturnStatus::Cancelled;

            return $this->supplierReturnRepository->saveReturn($lockedReturn);
        });
    }

    private function findVerifiedReceipt(string $encryptedId): GoodsReceipt
    {
        return $this->findVerifiedReceiptById($this->decryptId($encryptedId, 'goods_receipt_encrypted_id'));
    }

    private function findVerifiedReceiptById(int $id, bool $lock = false): GoodsReceipt
    {
        $receipt = $this->supplierReturnRepository->goodsReceiptForReturn($id, $lock);

        return $receipt ?? throw ValidationException::withMessages(['goods_receipt_encrypted_id' => 'Sélectionnez une réception fournisseur vérifiée.']);
    }

    /** @param list<array<string, mixed>> $items */
    private function prepareItems(GoodsReceipt $receipt, array $items): array
    {
        $preparedItems = [];
        $seenReceiptItems = [];

        foreach ($items as $index => $itemData) {
            $field = "items.{$index}.goods_receipt_item_encrypted_id";
            $receiptItemId = $this->decryptId($itemData['goods_receipt_item_encrypted_id'], $field);

            if (isset($seenReceiptItems[$receiptItemId])) {
                throw ValidationException::withMessages([$field => 'Une ligne réceptionnée ne peut apparaître qu’une seule fois.']);
            }

            $seenReceiptItems[$receiptItemId] = true;
            $receiptItem = $this->supplierReturnRepository->goodsReceiptItemForReturn((int) $receipt->id, $receiptItemId);

            if ($receiptItem === null) {
                throw ValidationException::withMessages([$field => 'La ligne choisie ne correspond pas à la réception fournisseur.']);
            }

            $quantity = (float) $itemData['document_quantity'];
            $conversionFactor = (float) ($receiptItem->conversion_factor ?: 1);

            if ($conversionFactor <= 0) {
                throw ValidationException::withMessages([$field => 'L’unité de cette ligne ne permet pas de convertir la quantité en stock.']);
            }

            $this->assertAvailableQuantity($receiptItem, $quantity);
            $unitCost = (float) ($receiptItem->unit_cost ?? 0);
            $preparedItems[] = [
                'goods_receipt_item_id' => $receiptItem->id,
                'product_id' => $receiptItem->product_id,
                'product_unit_id' => $receiptItem->product_unit_id,
                'item_reference' => $receiptItem->item_reference,
                'product_name' => $receiptItem->product_name ?? $receiptItem->product?->name,
                'description' => $receiptItem->description,
                'document_unit' => $receiptItem->document_unit,
                'conversion_factor' => number_format($conversionFactor, 6, '.', ''),
                'document_quantity' => number_format($quantity, 6, '.', ''),
                'base_quantity' => number_format($quantity * $conversionFactor, 6, '.', ''),
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'total_amount' => number_format($quantity * $unitCost, 2, '.', ''),
                'reason' => $itemData['reason'] ?? null,
                'notes' => $itemData['notes'] ?? null,
            ];
        }

        return $preparedItems;
    }

    private function assertAvailableQuantity(GoodsReceiptItem $receiptItem, float $requestedQuantity): void
    {
        $conversionFactor = (float) ($receiptItem->conversion_factor ?: 1);
        $receivedBaseQuantity = max(0, (float) ($receiptItem->base_quantity ?? ((float) $receiptItem->observed_quantity * $conversionFactor))
            - (float) ($receiptItem->damaged_base_quantity ?? 0));
        $returnedBaseQuantity = (float) $this->supplierReturnRepository->verifiedReturnedBaseQuantity((int) $receiptItem->id);
        $remainingQuantity = max(0, ($receivedBaseQuantity - $returnedBaseQuantity) / $conversionFactor);

        if ($requestedQuantity <= 0 || $requestedQuantity > $remainingQuantity + 0.000001) {
            throw ValidationException::withMessages(['items' => "La quantité de retour dépasse le solde disponible pour {$receiptItem->product_name}."]);
        }
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
