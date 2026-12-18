<?php

namespace App\Services;

use App\Enums\SupplierInvoiceStatus;
use App\Interfaces\SupplierInvoiceManagementInterface;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierInvoiceManagementService
{
    public function __construct(private SupplierInvoiceManagementInterface $supplierInvoiceRepository) {}

    public function invoices(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->supplierInvoiceRepository->paginateInvoices($filters, $perPage);
    }

    public function supplierId(string $encryptedId): int
    {
        return $this->decryptId($encryptedId, 'supplier_encrypted_id');
    }

    public function invoice(string $encryptedId): SupplierInvoice
    {
        $invoice = $this->supplierInvoiceRepository->invoiceById($this->decryptId($encryptedId));

        return $invoice ?? throw ValidationException::withMessages(['encrypted_id' => 'La facture sélectionnée est introuvable.']);
    }

    public function suppliers(): Collection
    {
        return $this->supplierInvoiceRepository->activeSuppliers()
            ->map(fn ($supplier): array => [
                'encrypted_id' => Crypt::encryptString((string) $supplier->id),
                'code' => $supplier->code,
                'name' => $supplier->name,
                'currency' => $supplier->currency,
            ]);
    }

    public function options(): array
    {
        $suppliers = $this->supplierInvoiceRepository->activeSuppliers();
        $supplierEncryptedIds = $suppliers->mapWithKeys(fn ($supplier): array => [
            $supplier->id => Crypt::encryptString((string) $supplier->id),
        ]);

        return [
            'suppliers' => $suppliers->map(fn ($supplier): array => [
                'encrypted_id' => $supplierEncryptedIds[$supplier->id],
                'code' => $supplier->code,
                'name' => $supplier->name,
                'currency' => $supplier->currency,
            ]),
            'purchase_orders' => $this->supplierInvoiceRepository->validatedPurchaseOrders()
                ->map(fn ($order): array => [
                    'encrypted_id' => Crypt::encryptString((string) $order->id),
                    'reference' => $order->reference,
                    'supplier_encrypted_id' => $supplierEncryptedIds[$order->supplier_id] ?? null,
                    'supplier_code' => $order->supplier?->code,
                    'supplier_name' => $order->supplier?->name,
                    'currency' => $order->currency,
                ]),
        ];
    }

    public function productItemsForPurchaseOrder(string $encryptedId): Collection
    {
        $purchaseOrderId = $this->decryptId($encryptedId, 'purchase_order_encrypted_id');

        if ($this->supplierInvoiceRepository->purchaseOrderSupplierId($purchaseOrderId) === null) {
            throw ValidationException::withMessages(['purchase_order_encrypted_id' => 'Le bon de commande sélectionné n’est pas disponible.']);
        }

        return $this->supplierInvoiceRepository->productItemsForPurchaseOrder($purchaseOrderId)
            ->map(fn (PurchaseOrderItem $item): array => [
                'encrypted_id' => Crypt::encryptString((string) $item->id),
                'product_name' => $item->product_name ?? $item->product?->name ?? $item->description,
                'product_reference' => $item->item_reference ?? $item->product?->reference,
                'description' => $item->description ?? $item->product_name ?? $item->product?->name,
                'document_unit' => $item->document_unit ?? $item->productUnit?->unit?->name,
                'ordered_quantity' => $item->document_quantity,
                'unit_price' => $item->document_unit_cost ?? '0.00',
                'subtotal' => $item->document_amount ?? number_format((float) $item->document_quantity * (float) ($item->document_unit_cost ?? 0), 2, '.', ''),
            ]);
    }

    public function create(array $data, User $actor): SupplierInvoice
    {
        [$supplierId, $purchaseOrderId] = $this->resolveReferences($data);
        $this->ensureInvoiceNumberAvailable($supplierId, $data['invoice_number']);
        [$attributes, $items] = $this->prepareInvoice($data, $purchaseOrderId);

        return $this->supplierInvoiceRepository->createInvoice([
            ...$attributes,
            'reference' => 'SINV-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'supplier_id' => $supplierId,
            'purchase_order_id' => $purchaseOrderId,
            'status' => SupplierInvoiceStatus::Draft,
            'created_by' => $actor->id,
        ], $items);
    }

    public function update(string $encryptedId, array $data): SupplierInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice, $data): SupplierInvoice {
            $lockedInvoice = $this->supplierInvoiceRepository->lockInvoiceById((int) $invoice->id);

            if ($lockedInvoice === null || $lockedInvoice->status !== SupplierInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une facture en brouillon peut être modifiée.']);
            }

            [$supplierId, $purchaseOrderId] = $this->resolveReferences($data);
            $this->ensureInvoiceNumberAvailable($supplierId, $data['invoice_number'], (int) $lockedInvoice->id);
            [$attributes, $items] = $this->prepareInvoice($data, $purchaseOrderId);

            return $this->supplierInvoiceRepository->updateInvoice($lockedInvoice, [
                ...$attributes,
                'supplier_id' => $supplierId,
                'purchase_order_id' => $purchaseOrderId,
            ], $items);
        });
    }

    public function validateInvoice(string $encryptedId, User $actor): SupplierInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice, $actor): SupplierInvoice {
            $lockedInvoice = $this->supplierInvoiceRepository->lockInvoiceById((int) $invoice->id);

            if ($lockedInvoice === null || $lockedInvoice->status !== SupplierInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une facture en brouillon peut être validée.']);
            }

            if (! $lockedInvoice->items()->exists()) {
                throw ValidationException::withMessages(['items' => 'Ajoutez au moins une ligne avant de valider la facture.']);
            }

            $lockedInvoice->status = SupplierInvoiceStatus::Validated;
            $lockedInvoice->validated_by = $actor->id;
            $lockedInvoice->validated_at = now();

            return $this->supplierInvoiceRepository->saveInvoice($lockedInvoice);
        });
    }

    public function cancel(string $encryptedId): SupplierInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice): SupplierInvoice {
            $lockedInvoice = $this->supplierInvoiceRepository->lockInvoiceById((int) $invoice->id);

            if ($lockedInvoice === null || $lockedInvoice->status !== SupplierInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une facture en brouillon peut être annulée.']);
            }

            $lockedInvoice->status = SupplierInvoiceStatus::Cancelled;

            return $this->supplierInvoiceRepository->saveInvoice($lockedInvoice);
        });
    }

    /** @return array{int, int|null} */
    private function resolveReferences(array $data): array
    {
        $supplierId = $this->decryptId($data['supplier_encrypted_id'], 'supplier_encrypted_id');
        $purchaseOrderId = isset($data['purchase_order_encrypted_id']) && $data['purchase_order_encrypted_id'] !== ''
            ? $this->decryptId($data['purchase_order_encrypted_id'], 'purchase_order_encrypted_id')
            : null;

        if (! $this->supplierInvoiceRepository->supplierExists($supplierId)) {
            throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est indisponible.']);
        }

        if ($purchaseOrderId !== null) {
            $orderSupplierId = $this->supplierInvoiceRepository->purchaseOrderSupplierId($purchaseOrderId);

            if ($orderSupplierId !== $supplierId) {
                throw ValidationException::withMessages(['purchase_order_encrypted_id' => 'Le bon de commande ne correspond pas au fournisseur sélectionné.']);
            }
        }

        return [$supplierId, $purchaseOrderId];
    }

    /** @return array{array<string, mixed>, list<array<string, mixed>>} */
    private function prepareInvoice(array $data, ?int $purchaseOrderId): array
    {
        $items = [];
        $subtotal = 0.0;
        $discountAmount = 0.0;
        $taxAmount = 0.0;

        foreach ($data['items'] as $item) {
            $purchaseOrderItemId = null;
            $productId = null;

            if (! empty($item['purchase_order_item_encrypted_id'])) {
                if ($purchaseOrderId === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne commandée exige un bon de commande lié à la facture.']);
                }

                $purchaseOrderItemId = $this->decryptId($item['purchase_order_item_encrypted_id'], 'items');
                $purchaseOrderItem = $this->supplierInvoiceRepository->purchaseOrderProductItem($purchaseOrderId, $purchaseOrderItemId);

                if ($purchaseOrderItem === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne produit ne correspond pas au bon de commande sélectionné.']);
                }

                $productId = $purchaseOrderItem->product_id;
            }

            $quantity = (float) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];
            $lineSubtotal = round($quantity * $unitPrice, 2);
            $lineDiscount = (float) ($item['discount_amount'] ?? 0);
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $lineTax = round(($lineSubtotal - $lineDiscount) * $taxRate / 100, 2);
            $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;
            $subtotal += $lineSubtotal;
            $discountAmount += $lineDiscount;
            $taxAmount += $lineTax;
            $items[] = [
                'product_id' => $productId,
                'purchase_order_item_id' => $purchaseOrderItemId,
                'description' => $item['description'],
                'accounting_reference' => $item['accounting_reference'] ?? null,
                'quantity' => number_format($quantity, 6, '.', ''),
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'subtotal' => number_format($lineSubtotal, 2, '.', ''),
                'discount_amount' => number_format($lineDiscount, 2, '.', ''),
                'tax_rate' => number_format($taxRate, 2, '.', ''),
                'tax_amount' => number_format($lineTax, 2, '.', ''),
                'total_amount' => number_format($lineTotal, 2, '.', ''),
                'notes' => $item['notes'] ?? null,
            ];
        }

        return [[
            'invoice_number' => $data['invoice_number'],
            'invoice_date' => $data['invoice_date'],
            'due_date' => $data['due_date'] ?? null,
            'currency' => $data['currency'],
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($discountAmount, 2, '.', ''),
            'tax_amount' => number_format($taxAmount, 2, '.', ''),
            'total_amount' => number_format($subtotal - $discountAmount + $taxAmount, 2, '.', ''),
            'notes' => $data['notes'] ?? null,
        ], $items];
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            return (int) Crypt::decryptString($encryptedId);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant fourni est invalide.']);
        }
    }

    private function ensureInvoiceNumberAvailable(int $supplierId, string $invoiceNumber, ?int $ignoreId = null): void
    {
        if ($this->supplierInvoiceRepository->invoiceNumberExists($supplierId, $invoiceNumber, $ignoreId)) {
            throw ValidationException::withMessages(['invoice_number' => 'Ce numéro existe déjà pour ce fournisseur.']);
        }
    }
}
