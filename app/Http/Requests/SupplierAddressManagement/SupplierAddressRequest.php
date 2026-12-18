<?php

namespace App\Http\Requests\SupplierAddressManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suppliers.update') ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'address_encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'label' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['HEAD_OFFICE', 'BILLING', 'WAREHOUSE', 'OTHER'])],
            'address' => ['required', 'string', 'max:10000'],
            'city' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:100'],
            'is_primary' => ['required', 'boolean', Rule::when($this->boolean('is_active') === false, ['declined'])],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
