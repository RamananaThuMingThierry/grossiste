<?php

namespace App\Http\Requests\CustomerDocumentManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeleteCustomerDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customers.delete') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['customer_encrypted_id' => ['required', 'string', 'max:500'], 'document_encrypted_id' => ['required', 'string', 'max:500']];
    }
}
