<?php

namespace App\Http\Requests\SalesOrderManagement;

use Illuminate\Foundation\Http\FormRequest;

class SalesOrderProductSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('sales_orders.create') ?? false)
            || ($this->user()?->can('sales_orders.update') ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['search' => ['required', 'string', 'min:2', 'max:100']];
    }
}
