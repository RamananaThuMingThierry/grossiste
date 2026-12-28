<?php

namespace App\Http\Requests\CashMovementManagement;

use Illuminate\Foundation\Http\FormRequest;

class CashMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cash_movements.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'cash_session_encrypted_id' => ['required', 'string', 'max:500'],
            'cash_movement_type_encrypted_id' => ['required', 'string', 'max:500'],
            'payment_method_encrypted_id' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'document_reference' => ['nullable', 'string', 'max:100'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
        ];
    }
}
