<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class SaveProductUnitRequest extends FormRequest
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
            'product_unit_encrypted_id' => [$this->isMethod('PUT') ? 'required' : 'prohibited', 'string', 'max:500'],
            'unit_encrypted_id' => ['required', 'string', 'max:500'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'conversion_factor' => ['bail', 'required', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:999999999999.999999'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_default' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'unit_encrypted_id' => 'unité de mesure',
            'name' => 'nom',
            'conversion_factor' => 'facteur de conversion',
            'is_default' => 'unité par défaut',
            'is_active' => 'statut',
            'sort_order' => 'ordre d’affichage',
        ];
    }
}
