<?php

namespace App\Http\Requests\SupplierManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'suppliers.update' : 'suppliers.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['COMPANY', 'INDIVIDUAL', 'OTHER'])],
            'nif' => ['nullable', 'string', 'max:50'],
            'stat' => ['nullable', 'string', 'max:50'],
            'rcs' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'description' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
            'primary_contact' => ['nullable', 'array'],
            'primary_contact.first_name' => ['nullable', 'string', 'max:255'],
            'primary_contact.last_name' => ['nullable', 'string', 'max:255'],
            'primary_contact.position' => ['nullable', 'string', 'max:255'],
            'primary_contact.phone' => ['nullable', 'string', 'max:30'],
            'primary_contact.email' => ['nullable', 'email', 'max:255'],
            'primary_address' => ['nullable', 'array'],
            'primary_address.address' => ['nullable', 'string', 'max:10000'],
            'primary_address.city' => ['nullable', 'string', 'max:255'],
            'primary_address.region' => ['nullable', 'string', 'max:255'],
            'primary_address.country' => ['nullable', 'string', 'max:100'],
        ];
    }
}
