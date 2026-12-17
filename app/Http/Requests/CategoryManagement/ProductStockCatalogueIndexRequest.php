<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Validation\Rules\In;

class ProductStockCatalogueIndexRequest extends ProductCatalogueIndexRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->user()->can('categories.update');
    }

    /** @return array<string, list<In|string>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'warehouse_code' => ['nullable', 'string', 'max:30'],
            'category_code' => ['nullable', 'string', 'max:50'],
        ];
    }
}
