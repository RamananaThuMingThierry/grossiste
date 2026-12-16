<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class ManageCategoryProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<In|string>> */
    public function rules(): array
    {
        $pageSizes = $this->input('tab') === 'movements' ? [10, 20, 50] : [10, 20, 50, 100];

        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'tab' => ['sometimes', Rule::in(['prices', 'units', 'images', 'barcodes', 'packagings', 'stock', 'movements', 'inventories', 'adjustments', 'price-history'])],
            'archived' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['exclude_unless:tab,price-history,movements', 'nullable', 'integer', Rule::in($pageSizes)],
            'search' => ['exclude_unless:tab,price-history,movements', 'nullable', 'string', 'max:255'],
            'unit_code' => ['exclude_unless:tab,price-history', 'nullable', 'string', 'max:50'],
            'user_encrypted_id' => ['exclude_unless:tab,price-history', 'nullable', 'string', 'max:500'],
            'stock_encrypted_id' => ['exclude_unless:tab,movements', 'nullable', 'string', 'max:500'],
            'warehouse_code' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
        ];
    }
}
