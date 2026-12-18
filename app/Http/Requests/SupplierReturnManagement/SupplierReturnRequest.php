<?php

namespace App\Http\Requests\SupplierReturnManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'supplier_returns.update' : 'supplier_returns.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'goods_receipt_encrypted_id' => ['required', 'string', 'max:500'],
            'return_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.goods_receipt_item_encrypted_id' => ['required', 'string', 'max:500'],
            'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.reason' => ['nullable', 'string', 'max:5000'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
