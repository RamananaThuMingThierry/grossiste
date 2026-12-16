<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class SaveCategoryProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.update');
    }

    /** @return array<string, list<Unique|string>> */
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $codeRules = ['bail', 'required', 'string', 'max:50'];
        $slugRules = ['bail', 'nullable', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'];
        if ($creating) {
            $codeRules[] = Rule::unique('products');
            $slugRules[] = Rule::unique('products');
        }

        return [
            ...($creating ? [
                'category_encrypted_id' => ['required', 'string', 'max:500'],
                'base_unit_encrypted_id' => ['required', 'string', 'max:500'],
                'warehouse_encrypted_id' => ['nullable', 'string', 'max:500'],
                ...UpdateProductPricesRequest::priceRules(),
            ] : [
                'product_encrypted_id' => ['required', 'string', 'max:500'],
            ]),
            'brand_encrypted_id' => ['nullable', 'string', 'max:500'],
            'code' => $codeRules,
            'name' => ['required', 'string', 'max:255'],
            'slug' => $slugRules,
            'description' => ['nullable', 'string', 'max:10000'],
            'reference' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'track_stock' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_encrypted_id' => 'sous-catégorie',
            'base_unit_encrypted_id' => 'unité de base',
            'brand_encrypted_id' => 'marque',
            'name' => 'nom',
            'track_stock' => 'suivi du stock',
            'is_active' => 'statut du produit',
            ...UpdateProductPricesRequest::priceAttributes(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Ce code produit est déjà utilisé.',
            'slug.unique' => 'Ce slug produit est déjà utilisé.',
            'slug.regex' => 'Le slug doit contenir des lettres minuscules, des chiffres et des tirets entre les mots.',
        ];
    }
}
