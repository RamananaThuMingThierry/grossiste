<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class SaveProductPackagingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'product_packaging_encrypted_id' => [$this->isMethod('PUT') ? 'required' : 'prohibited', 'string', 'max:500'],
            'packaging_encrypted_id' => ['required', 'string', 'max:500'],
            'quantity_per_packaging' => ['bail', 'sometimes', 'nullable', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:999999999999.999999'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_primary' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'packaging_encrypted_id' => 'emballage',
            'quantity_per_packaging' => 'quantité par emballage',
            'is_primary' => 'emballage principal',
            'is_active' => 'statut de l’association',
        ];
    }
}
