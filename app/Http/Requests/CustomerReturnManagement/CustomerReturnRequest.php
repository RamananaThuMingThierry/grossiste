<?php

namespace App\Http\Requests\CustomerReturnManagement;

use Illuminate\Foundation\Http\FormRequest;

class CustomerReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('put') ? 'customer_returns.update' : 'customer_returns.create') ?? false;
    }

    public function rules(): array
    {
        return ['encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'], 'delivery_note_encrypted_id' => ['required', 'string', 'max:500'], 'return_date' => ['required', 'date'], 'reason' => ['required', 'string', 'max:10000'], 'notes' => ['nullable', 'string', 'max:10000'], 'items' => ['required', 'array', 'min:1', 'max:100'], 'items.*.delivery_note_item_encrypted_id' => ['required', 'string', 'max:500'], 'items.*.document_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'], 'items.*.condition' => ['nullable', 'string', 'max:30'], 'items.*.reason' => ['nullable', 'string', 'max:5000'], 'items.*.observations' => ['nullable', 'string', 'max:5000']];
    }
}
