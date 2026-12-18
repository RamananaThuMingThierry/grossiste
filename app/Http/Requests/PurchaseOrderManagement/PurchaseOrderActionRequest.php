<?php

namespace App\Http\Requests\PurchaseOrderManagement;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchase_orders.validate')
            || $this->user()?->can('purchase_orders.cancel')
            || false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
