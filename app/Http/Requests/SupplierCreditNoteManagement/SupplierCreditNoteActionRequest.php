<?php

namespace App\Http\Requests\SupplierCreditNoteManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierCreditNoteActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/validate') ? 'supplier_credit_notes.validate' : 'supplier_credit_notes.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
