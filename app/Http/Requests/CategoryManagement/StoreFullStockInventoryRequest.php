<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Support\Arr;

class StoreFullStockInventoryRequest extends StoreProductStockInventoryRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'product_encrypted_id');
    }
}
