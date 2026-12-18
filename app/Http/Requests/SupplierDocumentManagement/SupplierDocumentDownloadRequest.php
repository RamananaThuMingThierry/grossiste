<?php

namespace App\Http\Requests\SupplierDocumentManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierDocumentDownloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suppliers.view') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'document_encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
