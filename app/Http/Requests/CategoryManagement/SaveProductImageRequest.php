<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class SaveProductImageRequest extends FormRequest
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
            'product_image_encrypted_id' => [$this->isMethod('PUT') ? 'required' : 'prohibited', 'string', 'max:500'],
            'product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'image' => ['bail', $this->isMethod('PUT') ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'product_unit_encrypted_id' => 'unité du produit',
            'alt_text' => 'texte alternatif',
            'is_primary' => 'image principale',
            'sort_order' => 'ordre d’affichage',
            'is_active' => 'statut de l’image',
        ];
    }
}
