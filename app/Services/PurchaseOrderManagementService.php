<?php

namespace App\Services;

use App\Enums\PurchaseOrderLineType;
use App\Enums\PurchaseOrderStatus;
use App\Interfaces\PurchaseOrderManagementInterface;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseOrderManagementService
{
    public function __construct(private PurchaseOrderManagementInterface $purchaseOrderRepository) {}

    /** @param array<string, mixed> $filters */
    public function purchaseOrders(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->purchaseOrderRepository->paginatePurchaseOrders($filters, $perPage);
    }

    /** @return array{suppliers: Collection, warehouses: Collection} */
    public function options(): array
    {
        return [
            'suppliers' => $this->purchaseOrderRepository->activeSuppliers(),
            'warehouses' => $this->purchaseOrderRepository->activeWarehouses(),
        ];
    }

    public function searchProducts(string $search): Collection
    {
        return $this->purchaseOrderRepository->searchProducts($search);
    }

    public function purchaseOrder(string $encryptedId): PurchaseOrder
    {
        $purchaseOrderId = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->purchaseOrderRepository->purchaseOrderById($purchaseOrderId)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le bon de commande sélectionné est introuvable.']);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): PurchaseOrder
    {
        $supplier = $this->findActiveSupplier($data['supplier_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        $items = $this->prepareItems($data['items']);
        $reference = $this->newReference();

        return $this->purchaseOrderRepository->createPurchaseOrder([
            'reference' => $reference,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'external_reference' => $data['external_reference'] ?? null,
            'order_date' => $data['order_date'],
            'status' => PurchaseOrderStatus::DRAFT,
            'currency' => strtoupper($data['currency']),
            'document_total' => $this->documentTotal($items),
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
        ], $items);
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedId, array $data): PurchaseOrder
    {
        $purchaseOrder = $this->purchaseOrder($encryptedId);
        $supplier = $this->findActiveSupplier($data['supplier_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        $items = $this->prepareItems($data['items']);

        return DB::transaction(function () use ($purchaseOrder, $data, $supplier, $warehouse, $items): PurchaseOrder {
            $lockedPurchaseOrder = $this->purchaseOrderRepository->lockPurchaseOrderById((int) $purchaseOrder->id);

            if ($lockedPurchaseOrder === null) {
                throw ValidationException::withMessages(['encrypted_id' => 'Le bon de commande sélectionné est introuvable.']);
            }

            if ($lockedPurchaseOrder->status !== PurchaseOrderStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seuls les bons de commande en brouillon peuvent être modifiés.']);
            }

            return $this->purchaseOrderRepository->updatePurchaseOrder($lockedPurchaseOrder, [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'external_reference' => $data['external_reference'] ?? null,
                'order_date' => $data['order_date'],
                'currency' => strtoupper($data['currency']),
                'document_total' => $this->documentTotal($items),
                'notes' => $data['notes'] ?? null,
            ], $items);
        });
    }

    public function validateOrder(string $encryptedId, User $actor): PurchaseOrder
    {
        $purchaseOrder = $this->purchaseOrder($encryptedId);

        return DB::transaction(function () use ($purchaseOrder, $actor): PurchaseOrder {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder($purchaseOrder);

            if ($lockedPurchaseOrder->status !== PurchaseOrderStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seul un bon de commande en brouillon peut être validé.']);
            }

            return $this->purchaseOrderRepository->updatePurchaseOrderStatus($lockedPurchaseOrder, [
                'status' => PurchaseOrderStatus::VALIDATED,
                'validated_by' => $actor->id,
                'validated_at' => now(),
            ]);
        });
    }

    public function cancelOrder(string $encryptedId): PurchaseOrder
    {
        $purchaseOrder = $this->purchaseOrder($encryptedId);

        return DB::transaction(function () use ($purchaseOrder): PurchaseOrder {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder($purchaseOrder);

            if ($lockedPurchaseOrder->status === PurchaseOrderStatus::CANCELLED) {
                throw ValidationException::withMessages(['status' => 'Ce bon de commande est déjà annulé.']);
            }

            if ($this->purchaseOrderRepository->hasReceiptsOrInvoices($lockedPurchaseOrder)) {
                throw ValidationException::withMessages(['status' => 'Un bon de commande lié à une réception ou à une facture ne peut pas être annulé.']);
            }

            return $this->purchaseOrderRepository->updatePurchaseOrderStatus($lockedPurchaseOrder, [
                'status' => PurchaseOrderStatus::CANCELLED,
            ]);
        });
    }

    private function lockedPurchaseOrder(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        return $this->purchaseOrderRepository->lockPurchaseOrderById((int) $purchaseOrder->id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le bon de commande sélectionné est introuvable.']);
    }

    private function findActiveSupplier(string $encryptedId): Supplier
    {
        $supplierId = $this->decryptId($encryptedId, 'supplier_encrypted_id');

        return $this->purchaseOrderRepository->activeSupplierById($supplierId)
            ?? throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est introuvable ou inactif.']);
    }

    private function findActiveWarehouse(string $encryptedId): Warehouse
    {
        $warehouseId = $this->decryptId($encryptedId, 'warehouse_encrypted_id');

        return $this->purchaseOrderRepository->activeWarehouseById($warehouseId)
            ?? throw ValidationException::withMessages(['warehouse_encrypted_id' => 'L’entrepôt sélectionné est introuvable ou inactif.']);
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

    /** @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function prepareItems(array $items): array
    {
        return array_map(function (array $item): array {
            $lineType = PurchaseOrderLineType::from($item['line_type']);
            $product = null;
            $productUnit = null;

            if ($lineType === PurchaseOrderLineType::PRODUCT) {
                if (empty($item['product_encrypted_id']) || empty($item['product_unit_encrypted_id'])) {
                    throw ValidationException::withMessages(['items' => 'Sélectionnez un produit et son conditionnement pour chaque ligne produit.']);
                }

                $productId = $this->decryptId($item['product_encrypted_id'], 'items');
                $productUnitId = $this->decryptId($item['product_unit_encrypted_id'], 'items');
                $productUnit = $this->purchaseOrderRepository->activeProductUnit($productId, $productUnitId);
                $product = $this->purchaseOrderRepository->activeProductById($productId);

                if ($product === null || $productUnit === null) {
                    throw ValidationException::withMessages(['items' => 'Le produit ou son conditionnement est introuvable ou inactif.']);
                }
            } elseif (trim((string) ($item['description'] ?? '')) === '') {
                throw ValidationException::withMessages(['items' => 'Une description est requise pour chaque ligne de service.']);
            }

            $quantity = (float) $item['document_quantity'];
            $unitCost = isset($item['document_unit_cost']) ? (float) $item['document_unit_cost'] : null;
            $conversionFactor = $productUnit === null ? 1 : (float) $productUnit->conversion_factor;
            $unitName = $productUnit?->name ?: $productUnit?->unit?->name;

            return [
                'line_type' => $lineType->value,
                'product_id' => $product?->id,
                'product_unit_id' => $productUnit?->id,
                'item_reference' => $product?->reference ?: $product?->code ?: ($item['item_reference'] ?? null),
                'product_name' => $product?->name,
                'description' => trim((string) ($item['description'] ?? $product?->name ?? '')),
                'document_unit' => $lineType === PurchaseOrderLineType::PRODUCT ? $unitName : ($item['document_unit'] ?? null),
                'conversion_factor' => $conversionFactor,
                'document_quantity' => $item['document_quantity'],
                'base_quantity' => number_format($quantity * $conversionFactor, 6, '.', ''),
                'document_unit_cost' => $unitCost,
                'document_amount' => $unitCost === null ? null : number_format($quantity * $unitCost, 2, '.', ''),
                'notes' => $item['notes'] ?? null,
            ];
        }, $items);
    }

    /** @param list<array<string, mixed>> $items */
    private function documentTotal(array $items): ?string
    {
        $amounts = array_filter(array_column($items, 'document_amount'), fn (mixed $amount): bool => $amount !== null);

        return $amounts === [] ? null : number_format(array_sum(array_map('floatval', $amounts)), 2, '.', '');
    }

    private function newReference(): string
    {
        do {
            $reference = 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while ($this->purchaseOrderRepository->referenceExists($reference));

        return $reference;
    }
}
