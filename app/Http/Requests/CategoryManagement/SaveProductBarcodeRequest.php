<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class SaveProductBarcodeRequest extends FormRequest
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
            'product_barcode_encrypted_id' => [$this->isMethod('PUT') ? 'required' : 'prohibited', 'string', 'max:500'],
            'product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'barcode' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:30'],
            'is_primary' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'product_unit_encrypted_id' => 'unité du produit',
            'barcode' => 'code-barres',
            'is_primary' => 'code-barres principal',
            'is_active' => 'statut du code-barres',
        ];
    }
}
