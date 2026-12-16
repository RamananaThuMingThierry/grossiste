<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductStockInventoryRequest extends FormRequest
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
            'warehouse_encrypted_id' => ['required', 'string', 'max:500'],
            'inventory_date' => ['required', 'date_format:Y-m-d'],
            'name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
