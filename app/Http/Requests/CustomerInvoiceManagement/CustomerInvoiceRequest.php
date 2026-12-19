<?php

namespace App\Http\Requests\CustomerInvoiceManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CustomerInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('put') ? 'customer_invoices.update' : 'customer_invoices.create') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'], 'customer_encrypted_id' => ['required', 'string', 'max:500'], 'sales_order_encrypted_id' => ['nullable', 'string', 'max:500'], 'invoice_number' => ['required', 'string', 'max:100'], 'invoice_date' => ['required', 'date'], 'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'], 'billing_address' => ['nullable', 'string', 'max:5000'], 'currency' => ['nullable', 'string', 'size:3'], 'shipping_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'], 'notes' => ['nullable', 'string', 'max:10000'], 'items' => ['required', 'array', 'min:1', 'max:200'], 'items.*.product_encrypted_id' => ['nullable', 'string', 'max:500'], 'items.*.product_unit_encrypted_id' => ['nullable', 'string', 'max:500'], 'items.*.sales_order_item_encrypted_id' => ['nullable', 'string', 'max:500'], 'items.*.product_name' => ['nullable', 'string', 'max:255'], 'items.*.item_reference' => ['nullable', 'string', 'max:255'], 'items.*.description' => ['required', 'string', 'max:10000'], 'items.*.document_unit' => ['nullable', 'string', 'max:50'], 'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'], 'items.*.unit_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'items.*.discount_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'], 'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'], 'items.*.notes' => ['nullable', 'string', 'max:5000']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('items', []) as $index => $item) {
                if (is_array($item) && isset($item['quantity'], $item['unit_price']) && (float) ($item['discount_amount'] ?? 0) > (float) $item['quantity'] * (float) $item['unit_price']) {
                    $validator->errors()->add("items.{$index}.discount_amount", 'La remise ne peut dépasser le sous-total.');
                }
            }
        }];
    }
}
