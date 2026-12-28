<?php

namespace App\Http\Requests\CashSessionManagement;

use App\Enums\RoleEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OpenCashSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCashier = $this->user()?->hasRole(RoleEnum::CASHIER->value) ?? false;

        return [
            'register_encrypted_id' => ['required', 'string', 'max:500'],
            'opening_amount' => [$isCashier ? 'prohibited' : 'required', 'numeric', 'min:0', 'decimal:0,2'],
            'opening_items' => [$isCashier ? 'required' : 'sometimes', 'array', 'min:1'],
            'opening_items.*.denomination_encrypted_id' => ['required', 'string', 'max:500', 'distinct'],
            'opening_items.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'opening_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
