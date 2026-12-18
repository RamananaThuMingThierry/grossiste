<?php

namespace App\Http\Requests\SupplierAddressManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeleteSupplierAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suppliers.delete') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'address_encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
