<?php

namespace App\Http\Requests\SalesOrderManagement;

use Illuminate\Foundation\Http\FormRequest;

class SalesOrderActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('sales_orders.validate') ?? false)
            || ($this->user()?->can('sales_orders.cancel') ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
            'cancellation_reason' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
