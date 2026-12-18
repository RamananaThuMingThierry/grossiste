<?php

namespace App\Http\Requests\SupplierInvoiceManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierInvoiceActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/validate') ? 'supplier_invoices.validate' : 'supplier_invoices.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
