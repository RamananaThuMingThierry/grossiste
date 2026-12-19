<?php

namespace App\Http\Requests\CustomerPaymentManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CustomerPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('put') ? 'customer_payments.update' : 'customer_payments.create') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'payment_method_encrypted_id' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'allocations' => ['required', 'array', 'min:1', 'max:100'],
            'allocations.*.customer_invoice_encrypted_id' => ['required', 'string', 'max:500'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $invoiceIds = [];
            $allocatedCents = 0;
            foreach ((array) $this->input('allocations', []) as $index => $allocation) {
                if (! is_array($allocation)) {
                    continue;
                }
                $invoiceId = $allocation['customer_invoice_encrypted_id'] ?? null;
                if (is_string($invoiceId) && $invoiceId !== '') {
                    if (in_array($invoiceId, $invoiceIds, true)) {
                        $validator->errors()->add("allocations.{$index}.customer_invoice_encrypted_id", 'Une facture ne peut apparaître qu’une fois.');
                    }
                    $invoiceIds[] = $invoiceId;
                }
                if (isset($allocation['amount']) && is_numeric($allocation['amount'])) {
                    $allocatedCents += (int) round((float) $allocation['amount'] * 100);
                }
            }
            if (is_numeric($this->input('amount')) && $allocatedCents > (int) round((float) $this->input('amount') * 100)) {
                $validator->errors()->add('allocations', 'Le total réparti dépasse le montant du règlement.');
            }
        }];
    }
}
