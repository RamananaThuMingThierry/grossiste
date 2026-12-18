<?php

namespace App\Http\Requests\SupplierContactManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeleteSupplierContactRequest extends FormRequest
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
            'contact_encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
