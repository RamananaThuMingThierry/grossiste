<?php

namespace App\Services;

use App\Enums\CustomerInvoiceStatus;
use App\Interfaces\CustomerInvoiceManagementInterface;
use App\Models\CustomerInvoice;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerInvoiceManagementService
{
    public function __construct(private CustomerInvoiceManagementInterface $repository) {}

    public function invoices(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginateInvoices($filters, $perPage);
    }

    public function invoice(string $encryptedId): CustomerInvoice
    {
        return $this->repository->invoiceById($this->decryptId($encryptedId)) ?? throw ValidationException::withMessages(['encrypted_id' => 'La facture est introuvable.']);
    }

    public function options(): array
    {
        return [
            'customers' => $this->repository->activeCustomers()->map(fn ($customer): array => ['encrypted_id' => Crypt::encryptString((string) $customer->id), 'code' => $customer->code, 'name' => $customer->name, 'nif' => $customer->nif, 'stat' => $customer->stat, 'currency' => $customer->currency]),
            'sales_orders' => $this->repository->validatedSalesOrders()->map(fn ($order): array => ['encrypted_id' => Crypt::encryptString((string) $order->id), 'reference' => $order->reference, 'customer_code' => $order->customer?->code, 'customer_name' => $order->customer?->name, 'currency' => $order->currency]),
        ];
    }

    public function salesOrderItems(string $encryptedId): Collection
    {
        $salesOrderId = $this->decryptId($encryptedId, 'sales_order_encrypted_id');
        if ($this->repository->salesOrderCustomerId($salesOrderId) === null) {
            throw ValidationException::withMessages(['sales_order_encrypted_id' => 'La commande sélectionnée est indisponible.']);
        }

        return $this->repository->salesOrderItems($salesOrderId)->map(function ($item): array {
            $units = $item->product?->productUnits()->where('is_active', true)->with(['unit', 'price'])->get()->mapWithKeys(fn (ProductUnit $unit): array => [
                $unit->id => ['encrypted_id' => Crypt::encryptString((string) $unit->id), 'name' => $unit->unit?->name ?? $unit->name, 'conversion_factor' => $unit->conversion_factor, 'price' => $unit->price?->reference_price ?? 0],
            ]) ?? collect();

            return [
                'encrypted_id' => Crypt::encryptString((string) $item->id),
                'product_encrypted_id' => $item->product_id === null ? null : Crypt::encryptString((string) $item->product_id),
                'product_unit_encrypted_id' => $units[$item->product_unit_id]['encrypted_id'] ?? null,
                'product_name' => $item->product_name ?? $item->product?->name ?? $item->description,
                'item_reference' => $item->item_reference ?? $item->product?->reference,
                'description' => $item->description ?? $item->product_name,
                'document_unit' => $item->document_unit ?? $item->productUnit?->unit?->name,
                'product_units' => $units->values(),
                'quantity' => $item->document_quantity,
                'unit_price' => $item->document_unit_price ?? '0.00',
                'discount_amount' => $item->discount_amount ?? '0.00',
                'tax_rate' => $item->tax_rate ?? '0.00',
            ];
        });
    }

    public function products(string $search): Collection
    {
        return $this->repository->searchProducts($search)->map(fn ($product): array => [
            'encrypted_id' => Crypt::encryptString((string) $product->id), 'name' => $product->name, 'reference' => $product->reference,
            'units' => $product->productUnits->map(fn (ProductUnit $unit): array => ['encrypted_id' => Crypt::encryptString((string) $unit->id), 'name' => $unit->unit?->name ?? $unit->name, 'conversion_factor' => $unit->conversion_factor, 'price' => $unit->price?->reference_price ?? 0]),
        ]);
    }

    public function create(array $data, User $actor): CustomerInvoice
    {
        $customerId = $this->decryptId($data['customer_encrypted_id'], 'customer_encrypted_id');
        if (! $this->repository->customerExists($customerId)) {
            throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est indisponible.']);
        }
        $salesOrderId = $this->resolveSalesOrder($data, $customerId);
        $this->ensureNumberAvailable($data['invoice_number']);
        [$attributes, $items] = $this->prepare($data, $customerId, $salesOrderId);

        return $this->repository->createInvoice([...$attributes, 'reference' => 'CINV-'.now()->format('Ymd').'-'.Str::upper(Str::random(7)), 'customer_id' => $customerId, 'sales_order_id' => $salesOrderId, 'status' => CustomerInvoiceStatus::Draft, 'created_by' => $actor->id], $items);
    }

    public function update(string $encryptedId, array $data): CustomerInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice, $data): CustomerInvoice {
            $locked = $this->repository->lockInvoiceById((int) $invoice->id);
            if ($locked === null || $locked->status !== CustomerInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une facture brouillon peut être modifiée.']);
            }
            $customerId = $this->decryptId($data['customer_encrypted_id'], 'customer_encrypted_id');
            if (! $this->repository->customerExists($customerId)) {
                throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est indisponible.']);
            }
            $salesOrderId = $this->resolveSalesOrder($data, $customerId);
            $this->ensureNumberAvailable($data['invoice_number'], (int) $locked->id);
            [$attributes, $items] = $this->prepare($data, $customerId, $salesOrderId);

            return $this->repository->updateInvoice($locked, [...$attributes, 'customer_id' => $customerId, 'sales_order_id' => $salesOrderId], $items);
        });
    }

    public function validateInvoice(string $encryptedId, User $actor): CustomerInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice, $actor): CustomerInvoice {
            $locked = $this->repository->lockInvoiceById((int) $invoice->id);
            if ($locked === null || $locked->status !== CustomerInvoiceStatus::Draft || ! $locked->items()->exists()) {
                throw ValidationException::withMessages(['status' => 'La facture doit être un brouillon contenant au moins une ligne.']);
            }
            $locked->status = CustomerInvoiceStatus::Validated;
            $locked->validated_by = $actor->id;
            $locked->validated_at = now();

            return $this->repository->saveInvoice($locked);
        });
    }

    public function cancel(string $encryptedId): CustomerInvoice
    {
        $invoice = $this->invoice($encryptedId);

        return DB::transaction(function () use ($invoice): CustomerInvoice {
            $locked = $this->repository->lockInvoiceById((int) $invoice->id);
            if ($locked === null || $locked->status !== CustomerInvoiceStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seule une facture brouillon peut être annulée.']);
            }
            $locked->status = CustomerInvoiceStatus::Cancelled;

            return $this->repository->saveInvoice($locked);
        });
    }

    /** @return array{array<string, mixed>, list<array<string, mixed>>} */
    private function prepare(array $data, int $customerId, ?int $salesOrderId): array
    {
        $customer = $this->repository->activeCustomers()->firstWhere('id', $customerId);
        $items = [];
        $subtotal = 0.0;
        $discount = 0.0;
        $tax = 0.0;
        foreach ($data['items'] as $item) {
            $productId = isset($item['product_encrypted_id']) && $item['product_encrypted_id'] !== '' ? $this->decryptId($item['product_encrypted_id'], 'items') : null;
            $unitId = isset($item['product_unit_encrypted_id']) && $item['product_unit_encrypted_id'] !== '' ? $this->decryptId($item['product_unit_encrypted_id'], 'items') : null;
            $salesOrderItemId = null;
            if (! empty($item['sales_order_item_encrypted_id'])) {
                if ($salesOrderId === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne de commande exige une commande client liée à la facture.']);
                }
                $salesOrderItemId = $this->decryptId($item['sales_order_item_encrypted_id'], 'items');
                $orderItem = $this->repository->salesOrderProductItem($salesOrderId, $salesOrderItemId);
                if ($orderItem === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne ne correspond pas à la commande client sélectionnée.']);
                }
                $productId = $orderItem->product_id;
                $unitId = $orderItem->product_unit_id;
            }
            $unit = $unitId === null ? null : ProductUnit::query()->where('is_active', true)->find($unitId);
            if ($productId !== null && ($unit === null || (int) $unit->product_id !== $productId)) {
                throw ValidationException::withMessages(['items' => 'L’unité sélectionnée ne correspond pas au produit.']);
            }
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $lineSub = round($qty * $price, 2);
            $lineDiscount = (float) ($item['discount_amount'] ?? 0);
            $rate = (float) ($item['tax_rate'] ?? 0);
            $lineTax = round(($lineSub - $lineDiscount) * $rate / 100, 2);
            if ($lineDiscount > $lineSub) {
                throw ValidationException::withMessages(['items' => 'La remise ne peut dépasser le sous-total de la ligne.']);
            }
            $subtotal += $lineSub;
            $discount += $lineDiscount;
            $tax += $lineTax;
            $items[] = ['sales_order_item_id' => $salesOrderItemId, 'line_type' => $productId === null ? 'SERVICE' : 'PRODUCT', 'product_id' => $productId, 'product_unit_id' => $unit?->id, 'product_name' => $item['product_name'] ?? null, 'item_reference' => $item['item_reference'] ?? null, 'description' => $item['description'], 'accounting_reference' => $item['accounting_reference'] ?? null, 'document_unit' => $unit?->unit?->name ?? ($item['document_unit'] ?? null), 'conversion_factor' => $unit?->conversion_factor ?? 1, 'document_quantity' => number_format($qty, 6, '.', ''), 'base_quantity' => $unit === null ? null : number_format($qty * (float) $unit->conversion_factor, 6, '.', ''), 'document_unit_price' => number_format($price, 2, '.', ''), 'subtotal' => number_format($lineSub, 2, '.', ''), 'discount_amount' => number_format($lineDiscount, 2, '.', ''), 'tax_rate' => number_format($rate, 2, '.', ''), 'tax_amount' => number_format($lineTax, 2, '.', ''), 'total_amount' => number_format($lineSub - $lineDiscount + $lineTax, 2, '.', ''), 'notes' => $item['notes'] ?? null];
        }
        $shipping = (float) ($data['shipping_amount'] ?? 0);

        return [['invoice_number' => $data['invoice_number'], 'invoice_date' => $data['invoice_date'], 'due_date' => $data['due_date'] ?? null, 'customer_name' => $customer->name, 'customer_nif' => $customer->nif, 'customer_stat' => $customer->stat, 'billing_address' => $data['billing_address'] ?? null, 'currency' => $data['currency'] ?? $customer->currency, 'subtotal' => number_format($subtotal, 2, '.', ''), 'discount_amount' => number_format($discount, 2, '.', ''), 'tax_amount' => number_format($tax, 2, '.', ''), 'shipping_amount' => number_format($shipping, 2, '.', ''), 'total_amount' => number_format($subtotal - $discount + $tax + $shipping, 2, '.', ''), 'notes' => $data['notes'] ?? null], $items];
    }

    private function resolveSalesOrder(array $data, int $customerId): ?int
    {
        if (empty($data['sales_order_encrypted_id'])) {
            return null;
        }
        $salesOrderId = $this->decryptId($data['sales_order_encrypted_id'], 'sales_order_encrypted_id');
        if ($this->repository->salesOrderCustomerId($salesOrderId) !== $customerId) {
            throw ValidationException::withMessages(['sales_order_encrypted_id' => 'La commande sélectionnée ne correspond pas au client.']);
        }

        return $salesOrderId;
    }

    private function decryptId(string $value, string $field = 'encrypted_id'): int
    {
        try {
            return (int) Crypt::decryptString($value);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }
    }

    private function ensureNumberAvailable(string $number, ?int $ignoreId = null): void
    {
        if ($this->repository->invoiceNumberExists($number, $ignoreId)) {
            throw ValidationException::withMessages(['invoice_number' => 'Ce numéro de facture existe déjà.']);
        }
    }
}
