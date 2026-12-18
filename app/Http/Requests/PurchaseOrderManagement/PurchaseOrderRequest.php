<?php

namespace App\Http\Requests\PurchaseOrderManagement;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'purchase_orders.update' : 'purchase_orders.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'warehouse_encrypted_id' => ['required', 'string', 'max:500'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'order_date' => ['required', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.line_type' => ['required', 'in:PRODUCT,SERVICE'],
            'items.*.product_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.item_reference' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'items.*.document_unit' => ['nullable', 'string', 'max:50'],
            'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.document_unit_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
