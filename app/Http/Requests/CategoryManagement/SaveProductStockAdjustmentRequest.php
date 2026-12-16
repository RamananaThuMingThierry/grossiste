<?php

namespace App\Http\Requests\CategoryManagement;

use App\Enums\StockAdjustmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class SaveProductStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<In|string>> */
    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $draftFields = $creating ? [] : ['exclude_unless:action,edit,submit'];

        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'warehouse_encrypted_id' => [$creating ? 'required' : 'prohibited', 'string', 'max:500'],
            'adjustment_encrypted_id' => [$creating ? 'prohibited' : 'required', 'string', 'max:500'],
            'action' => [$creating ? 'prohibited' : 'required', 'in:edit,submit,validate,reopen,cancel'],
            'type' => [...$draftFields, 'required', Rule::in(array_column(StockAdjustmentType::manual(), 'value'))],
            'adjustment_date' => [...$draftFields, 'required', 'date_format:Y-m-d'],
            'quantity_after' => [...$draftFields, 'bail', 'required', 'numeric', 'decimal:0,6', 'min:0', 'max:999999999999.999999'],
            'reason' => [...$draftFields, 'required', 'string', 'max:1000'],
            'notes' => [...$draftFields, 'nullable', 'string', 'max:10000'],
            'cancellation_reason' => ['exclude_unless:action,cancel', 'required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'adjustment_date' => 'date d’ajustement',
            'quantity_after' => 'quantité disponible après ajustement',
            'reason' => 'motif',
            'cancellation_reason' => 'motif d’annulation',
        ];
    }
}
