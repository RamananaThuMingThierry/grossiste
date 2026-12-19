<?php

namespace App\Http\Requests\CustomerAccountManagement;

use App\Enums\CustomerAccountMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerAccountMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('customers.update') ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $types = array_map(fn (CustomerAccountMovementType $type): string => $type->value, CustomerAccountMovementType::cases());
        $directionRequired = in_array($this->input('type'), ['OPENING_BALANCE', 'ADJUSTMENT', 'REVERSAL'], true);

        return [
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'account_encrypted_id' => ['required', 'string', 'max:500'],
            'type' => ['required', Rule::in($types)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'direction' => [Rule::requiredIf($directionRequired), 'nullable', Rule::in(['DEBIT', 'CREDIT'])],
            'document_reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'occurred_at' => ['required', 'date'],
        ];
    }
}
