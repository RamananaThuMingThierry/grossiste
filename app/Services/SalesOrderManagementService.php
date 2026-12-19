<?php

namespace App\Services;

use App\Enums\SalesOrderLineType;
use App\Enums\SalesOrderStatus;
use App\Interfaces\SalesOrderManagementInterface;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SalesOrderManagementService
{
    public function __construct(private SalesOrderManagementInterface $salesOrderRepository) {}

    /** @param array<string, mixed> $filters */
    public function salesOrders(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->salesOrderRepository->paginateSalesOrders($filters, $perPage);
    }

    /** @return array{customers: Collection, warehouses: Collection} */
    public function options(): array
    {
        return ['customers' => $this->salesOrderRepository->activeCustomers(), 'warehouses' => $this->salesOrderRepository->activeWarehouses()];
    }

    public function searchProducts(string $search): Collection
    {
        return $this->salesOrderRepository->searchActiveProducts($search);
    }

    public function salesOrder(string $encryptedId): SalesOrder
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->salesOrderRepository->salesOrderById($id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'La commande client sélectionnée est introuvable.']);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): SalesOrder
    {
        $customer = $this->findActiveCustomer($data['customer_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        [$items, $totals] = $this->prepareItems($data['items'], (float) ($data['discount_amount'] ?? 0), (float) ($data['shipping_amount'] ?? 0));

        return $this->salesOrderRepository->createSalesOrder([
            'reference' => $this->newReference(),
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'external_reference' => $data['external_reference'] ?? null,
            'order_date' => $data['order_date'],
            'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
            'status' => SalesOrderStatus::Draft,
            'currency' => strtoupper($data['currency']),
            ...$totals,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
        ], $items);
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedId, array $data): SalesOrder
    {
        $salesOrder = $this->salesOrder($encryptedId);
        $customer = $this->findActiveCustomer($data['customer_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        [$items, $totals] = $this->prepareItems($data['items'], (float) ($data['discount_amount'] ?? 0), (float) ($data['shipping_amount'] ?? 0));

        return DB::transaction(function () use ($salesOrder, $data, $customer, $warehouse, $items, $totals): SalesOrder {
            $lockedSalesOrder = $this->salesOrderRepository->lockSalesOrderById((int) $salesOrder->id)
                ?? throw ValidationException::withMessages(['encrypted_id' => 'La commande client sélectionnée est introuvable.']);

            if ($lockedSalesOrder->status !== SalesOrderStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seules les commandes en brouillon peuvent être modifiées.']);
            }

            return $this->salesOrderRepository->updateSalesOrder($lockedSalesOrder, [
                'customer_id' => $customer->id,
                'warehouse_id' => $warehouse->id,
                'external_reference' => $data['external_reference'] ?? null,
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'currency' => strtoupper($data['currency']),
                ...$totals,
                'notes' => $data['notes'] ?? null,
            ], $items);
        });
    }

    public function validateOrder(string $encryptedId, User $actor): SalesOrder
    {
        $salesOrder = $this->salesOrder($encryptedId);

        return DB::transaction(function () use ($salesOrder, $actor): SalesOrder {
            $lockedSalesOrder = $this->lockedSalesOrder($salesOrder);

            if ($lockedSalesOrder->status !== SalesOrderStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une commande en brouillon peut être validée.']);
            }

            return $this->salesOrderRepository->updateSalesOrderStatus($lockedSalesOrder, [
                'status' => SalesOrderStatus::Validated,
                'validated_by' => $actor->id,
                'validated_at' => now(),
            ]);
        });
    }

    public function cancelOrder(string $encryptedId, User $actor, ?string $reason): SalesOrder
    {
        $salesOrder = $this->salesOrder($encryptedId);

        return DB::transaction(function () use ($salesOrder, $actor, $reason): SalesOrder {
            $lockedSalesOrder = $this->lockedSalesOrder($salesOrder);

            if ($lockedSalesOrder->status === SalesOrderStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => 'Cette commande client est déjà annulée.']);
            }

            if ($this->salesOrderRepository->hasInvoices($lockedSalesOrder)) {
                throw ValidationException::withMessages(['status' => 'Une commande liée à une facture client ne peut pas être annulée.']);
            }

            return $this->salesOrderRepository->updateSalesOrderStatus($lockedSalesOrder, [
                'status' => SalesOrderStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);
        });
    }

    private function lockedSalesOrder(SalesOrder $salesOrder): SalesOrder
    {
        return $this->salesOrderRepository->lockSalesOrderById((int) $salesOrder->id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'La commande client sélectionnée est introuvable.']);
    }

    private function findActiveCustomer(string $encryptedId): Customer
    {
        $customerId = $this->decryptId($encryptedId, 'customer_encrypted_id');

        return $this->salesOrderRepository->activeCustomerById($customerId)
            ?? throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est introuvable ou inactif.']);
    }

    private function findActiveWarehouse(string $encryptedId): Warehouse
    {
        $warehouseId = $this->decryptId($encryptedId, 'warehouse_encrypted_id');

        return $this->salesOrderRepository->activeWarehouseById($warehouseId)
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
     * @return array{0: list<array<string, mixed>>, 1: array{subtotal: string, discount_amount: string, tax_amount: string, shipping_amount: string, total_amount: string}}
     */
    private function prepareItems(array $items, float $headerDiscount, float $shippingAmount): array
    {
        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $taxTotal = 0.0;
        $preparedItems = [];

        foreach ($items as $item) {
            $lineType = SalesOrderLineType::from($item['line_type']);
            $quantity = (float) $item['document_quantity'];
            $unitPrice = (float) $item['document_unit_price'];
            $productId = null;
            $productUnitId = null;
            $conversionFactor = 1.0;
            $baseQuantity = $quantity;
            $productName = $item['product_name'] ?? null;
            $itemReference = $item['item_reference'] ?? null;
            $documentUnit = $item['document_unit'] ?? null;

            $productEncryptedId = $item['product_encrypted_id'] ?? null;
            $productUnitEncryptedId = $item['product_unit_encrypted_id'] ?? null;

            if ($productEncryptedId !== null || $productUnitEncryptedId !== null) {
                if ($lineType !== SalesOrderLineType::Product || $productEncryptedId === null || $productUnitEncryptedId === null) {
                    throw ValidationException::withMessages(['items' => 'Sélectionnez le produit et son unité pour chaque ligne catalogue.']);
                }

                $selectedProductId = $this->decryptId($productEncryptedId, 'items');
                $selectedProductUnitId = $this->decryptId($productUnitEncryptedId, 'items');
                $product = $this->salesOrderRepository->activeProductById($selectedProductId);
                $productUnit = $this->salesOrderRepository->activeProductUnit($selectedProductId, $selectedProductUnitId);

                if ($product === null || $productUnit === null) {
                    throw ValidationException::withMessages(['items' => 'Le produit ou son unité sélectionnée est introuvable ou inactif.']);
                }

                $productId = (int) $product->id;
                $productUnitId = (int) $productUnit->id;
                $conversionFactor = (float) $productUnit->conversion_factor;
                $baseQuantity = round($quantity * $conversionFactor, 6);
                $productName = $product->name;
                $itemReference = $product->reference ?: $product->code;
                $documentUnit = $productUnit->name ?: $productUnit->unit?->name ?: $productUnit->unit?->symbol ?: $productUnit->code;
            }

            $lineSubtotal = round($quantity * $unitPrice, 2);
            $lineDiscount = round((float) ($item['discount_amount'] ?? 0), 2);

            if ($lineDiscount > $lineSubtotal) {
                throw ValidationException::withMessages(['items' => 'La remise d’une ligne ne peut pas dépasser son montant.']);
            }

            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $taxAmount = round(($lineSubtotal - $lineDiscount) * $taxRate / 100, 2);
            $lineTotal = round($lineSubtotal - $lineDiscount + $taxAmount, 2);
            $subtotal += $lineSubtotal;
            $lineDiscountTotal += $lineDiscount;
            $taxTotal += $taxAmount;
            $preparedItems[] = [
                'line_type' => $lineType->value,
                'product_id' => $productId,
                'product_unit_id' => $productUnitId,
                'item_reference' => $itemReference,
                'product_name' => $productName,
                'description' => trim($item['description']),
                'document_unit' => $documentUnit,
                'conversion_factor' => number_format($conversionFactor, 6, '.', ''),
                'document_quantity' => $quantity,
                'base_quantity' => $baseQuantity,
                'document_unit_price' => $this->money($unitPrice),
                'subtotal' => $this->money($lineSubtotal),
                'discount_amount' => $this->money($lineDiscount),
                'tax_rate' => $this->money($taxRate),
                'tax_amount' => $this->money($taxAmount),
                'total_amount' => $this->money($lineTotal),
                'notes' => $item['notes'] ?? null,
            ];
        }

        if ($headerDiscount > $subtotal - $lineDiscountTotal) {
            throw ValidationException::withMessages(['discount_amount' => 'La remise générale dépasse le montant après remises des lignes.']);
        }

        $total = round($subtotal - $lineDiscountTotal - $headerDiscount + $taxTotal + $shippingAmount, 2);

        return [$preparedItems, [
            'subtotal' => $this->money($subtotal),
            'discount_amount' => $this->money($headerDiscount + $lineDiscountTotal),
            'tax_amount' => $this->money($taxTotal),
            'shipping_amount' => $this->money($shippingAmount),
            'total_amount' => $this->money($total),
        ]];
    }

    private function money(float $amount): string
    {
        return number_format(round($amount, 2), 2, '.', '');
    }

    private function newReference(): string
    {
        do {
            $reference = 'SO-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while ($this->salesOrderRepository->referenceExists($reference));

        return $reference;
    }
}
