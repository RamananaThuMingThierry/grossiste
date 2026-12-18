<?php

namespace App\Http\Requests\GoodsReceiptManagement;

use Illuminate\Foundation\Http\FormRequest;

class GoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'goods_receipts.update' : 'goods_receipts.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'purchase_order_encrypted_id' => ['required', 'string', 'max:500'],
            'delivery_note_reference' => ['nullable', 'string', 'max:255'],
            'receipt_date' => ['required', 'date'],
            'observations' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.purchase_order_item_encrypted_id' => ['required', 'string', 'max:500'],
            'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.observed_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.damaged_quantity' => ['nullable', 'numeric', 'min:0', 'decimal:0,6'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
