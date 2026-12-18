<?php

namespace App\Http\Requests\SupplierReturnManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierReturnIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supplier_returns.view') ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:DRAFT,VERIFIED,CANCELLED'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
