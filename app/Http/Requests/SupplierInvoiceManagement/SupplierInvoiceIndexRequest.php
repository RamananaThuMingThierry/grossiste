<?php

namespace App\Http\Requests\SupplierInvoiceManagement;

use App\Enums\SupplierInvoiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierInvoiceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supplier_invoices.view') ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(SupplierInvoiceStatus::class)],
            'supplier_encrypted_id' => ['nullable', 'string', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ];
    }
}
