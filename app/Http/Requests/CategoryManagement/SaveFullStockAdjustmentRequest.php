<?php

namespace App\Http\Requests\CategoryManagement;

use App\Enums\StockAdjustmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFullStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $draft = $creating ? [] : ['exclude_unless:action,edit,submit'];
        $quantity = ['bail', 'required', 'numeric', 'decimal:0,6', 'min:0', 'max:999999999999.999999'];

        return [
            'warehouse_encrypted_id' => [$creating ? 'required' : 'prohibited', 'string', 'max:500'],
            'adjustment_encrypted_id' => [$creating ? 'prohibited' : 'required', 'string', 'max:500'],
            'action' => [$creating ? 'prohibited' : 'required', 'in:edit,submit,validate,reopen,cancel'],
            'type' => [...$draft, 'required', Rule::in(array_column(StockAdjustmentType::manual(), 'value'))],
            'adjustment_date' => [...$draft, 'required', 'date_format:Y-m-d'],
            'reason' => [...$draft, 'required', 'string', 'max:1000'],
            'notes' => [...$draft, 'nullable', 'string', 'max:10000'],
            'items' => [...$draft, 'required', 'array', 'list', 'min:1'],
            'items.*' => ['array:product_encrypted_id,quantity_after,id'],
            'items.*.product_encrypted_id' => [$creating ? 'required' : 'prohibited', 'string', 'max:500', 'distinct'],
            'items.*.id' => [$creating ? 'prohibited' : 'required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity_after' => $quantity,
            'cancellation_reason' => ['exclude_unless:action,cancel', 'required', 'string', 'max:1000'],
        ];
    }
}
