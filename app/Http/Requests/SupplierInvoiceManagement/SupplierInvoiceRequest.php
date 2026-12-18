<?php

namespace App\Http\Requests\SupplierInvoiceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SupplierInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'supplier_invoices.update' : 'supplier_invoices.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'purchase_order_encrypted_id' => ['nullable', 'string', 'max:500'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.purchase_order_item_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.accounting_reference' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $purchaseOrderItemIds = [];

            foreach ((array) $this->input('items', []) as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $purchaseOrderItemId = $item['purchase_order_item_encrypted_id'] ?? null;
                if (is_string($purchaseOrderItemId) && $purchaseOrderItemId !== '') {
                    if (in_array($purchaseOrderItemId, $purchaseOrderItemIds, true)) {
                        $validator->errors()->add("items.{$index}.purchase_order_item_encrypted_id", 'Un produit commandé ne peut apparaître qu’une fois.');
                    }
                    $purchaseOrderItemIds[] = $purchaseOrderItemId;
                }

                if (! isset($item['quantity'], $item['unit_price'], $item['discount_amount'])) {
                    continue;
                }

                $subtotal = (float) $item['quantity'] * (float) $item['unit_price'];

                if ((float) $item['discount_amount'] > $subtotal) {
                    $validator->errors()->add("items.{$index}.discount_amount", 'La remise ne peut pas dépasser le sous-total.');
                }
            }
        }];
    }
}
