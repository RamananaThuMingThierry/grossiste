<?php

namespace App\Http\Requests\SupplierPaymentManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierPaymentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/validate') ? 'supplier_payments.validate' : 'supplier_payments.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
