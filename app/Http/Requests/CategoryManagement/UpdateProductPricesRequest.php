<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductPricesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.update');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'product_price_encrypted_id' => [$this->isMethod('POST') ? 'prohibited' : 'nullable', 'string', 'max:500'],
            'product_unit_encrypted_id' => ['nullable', 'string', 'max:500'],
            'warehouse_encrypted_id' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
            ...array_map(static fn (array $rules): array => ['present', ...$rules], self::priceRules()),
        ];
    }

    /** @return array{purchase_price: list<string>, reference_price: list<string>} */
    public static function priceRules(): array
    {
        $rules = ['bail', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'];

        return ['purchase_price' => $rules, 'reference_price' => $rules];
    }

    /** @return array{purchase_price: string, reference_price: string} */
    public function attributes(): array
    {
        return self::priceAttributes();
    }

    /** @return array{purchase_price: string, reference_price: string} */
    public static function priceAttributes(): array
    {
        return ['purchase_price' => 'prix d’achat', 'reference_price' => 'prix de vente de référence'];
    }
}
