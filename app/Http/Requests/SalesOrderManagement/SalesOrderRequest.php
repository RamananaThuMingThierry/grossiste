<?php

namespace App\Http\Requests\SalesOrderManagement;

use Illuminate\Foundation\Http\FormRequest;

class SalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'sales_orders.update' : 'sales_orders.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $dateRules = ['nullable', 'date', 'after_or_equal:order_date'];

        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'warehouse_encrypted_id' => ['required', 'string', 'max:500'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => $dateRules,
            'currency' => ['required', 'string', 'size:3'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.line_type' => ['required', 'in:PRODUCT,SERVICE'],
            'items.*.product_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.item_reference' => ['nullable', 'string', 'max:255'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['required', 'string', 'max:5000'],
            'items.*.document_unit' => ['nullable', 'string', 'max:50'],
            'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.document_unit_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
