<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductStockInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $count = ['bail', 'exclude_unless:action,count,submit', 'required', 'numeric', 'decimal:0,6', 'min:0', 'max:999999999999.999999'];

        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'inventory_encrypted_id' => ['required', 'string', 'max:500'],
            'action' => ['required', 'in:start,count,submit,validate,recount,cancel'],
            'counted_quantity' => $count,
            'damaged_quantity' => $count,
            'notes' => ['exclude_unless:action,count,submit', 'nullable', 'string', 'max:10000'],
            'cancellation_reason' => ['exclude_unless:action,cancel', 'required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'counted_quantity' => 'quantité disponible comptée',
            'damaged_quantity' => 'quantité endommagée comptée',
            'cancellation_reason' => 'motif d’annulation',
        ];
    }
}
