<?php

namespace App\Http\Requests\CashDenominationManagement;

use App\Enums\CashDenominationType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashDenominationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'cash_denominations.update' : 'cash_denominations.create';

        return $this->user()?->can($permission) ?? false;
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
            'currency' => ['required', 'string', 'size:3', 'alpha:ascii'],
            'name' => ['required', 'string', 'max:100'],
            'value' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'type' => ['required', Rule::enum(CashDenominationType::class)],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
