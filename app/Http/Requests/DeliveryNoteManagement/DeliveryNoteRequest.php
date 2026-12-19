<?php

namespace App\Http\Requests\DeliveryNoteManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'delivery_notes.update' : 'delivery_notes.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'warehouse_encrypted_id' => ['required', 'string', 'max:500'],
            'delivery_date' => ['required', 'date'],
            'delivery_address' => ['nullable', 'string', 'max:10000'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.line_type' => ['required', 'in:PRODUCT,SERVICE'],
            'items.*.product_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.item_reference' => ['nullable', 'string', 'max:255'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['required', 'string', 'max:10000'],
            'items.*.document_unit' => ['nullable', 'string', 'max:50'],
            'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
