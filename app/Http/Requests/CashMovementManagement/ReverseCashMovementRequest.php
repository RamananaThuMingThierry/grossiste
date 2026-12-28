<?php

namespace App\Http\Requests\CashMovementManagement;

use Illuminate\Foundation\Http\FormRequest;

class ReverseCashMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cash_movements.reverse') ?? false;
    }

    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
            'reversal_type_encrypted_id' => ['required', 'string', 'max:500'],
            'reason' => ['required', 'string', 'max:5000'],
            'document_reference' => ['nullable', 'string', 'max:100'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
        ];
    }
}
