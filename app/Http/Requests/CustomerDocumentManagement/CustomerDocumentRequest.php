<?php

namespace App\Http\Requests\CustomerDocumentManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customers.update') ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $isUpdate = $this->input('_method') === 'PUT';
        $extensions = 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx';

        return [
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'document_encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'type' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'file' => [$isUpdate ? 'nullable' : 'required', 'file', "mimes:{$extensions}", "extensions:{$extensions}", 'max:20480'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($this->filled('issued_at'), ['after_or_equal:issued_at'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
