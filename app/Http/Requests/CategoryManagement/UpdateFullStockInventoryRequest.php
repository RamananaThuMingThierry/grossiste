<?php

namespace App\Http\Requests\CategoryManagement;

class UpdateFullStockInventoryRequest extends ShowStockInventoryRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $quantity = ['bail', 'required', 'numeric', 'decimal:0,6', 'min:0', 'max:999999999999.999999'];

        return [
            ...parent::rules(),
            'action' => ['required', 'in:start,count,submit,validate,recount,cancel'],
            'counts' => ['exclude_unless:action,count,submit', 'required_if:action,count', 'array', 'list'],
            'counts.*' => ['array:id,counted_quantity,damaged_quantity,notes'],
            'counts.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'counts.*.counted_quantity' => $quantity,
            'counts.*.damaged_quantity' => $quantity,
            'counts.*.notes' => ['nullable', 'string', 'max:10000'],
            'cancellation_reason' => ['exclude_unless:action,cancel', 'required', 'string', 'max:1000'],
        ];
    }
}
