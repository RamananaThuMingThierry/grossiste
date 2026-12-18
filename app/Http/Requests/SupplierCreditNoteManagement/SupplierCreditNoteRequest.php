<?php

namespace App\Http\Requests\SupplierCreditNoteManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SupplierCreditNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'supplier_credit_notes.update' : 'supplier_credit_notes.create';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'supplier_encrypted_id' => ['required', 'string', 'max:500'],
            'supplier_invoice_encrypted_id' => ['nullable', 'string', 'max:500'],
            'supplier_return_encrypted_id' => ['nullable', 'string', 'max:500'],
            'credit_note_number' => ['required', 'string', 'max:100'],
            'credit_note_date' => ['required', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'reason' => ['required', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.supplier_invoice_item_encrypted_id' => ['nullable', 'string', 'max:500'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.subtotal' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.reason' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->filled('supplier_invoice_encrypted_id') && ! $this->filled('supplier_return_encrypted_id')) {
                $validator->errors()->add('supplier_invoice_encrypted_id', 'Liez l’avoir à une facture ou à un retour fournisseur.');
            }
        }];
    }
}
