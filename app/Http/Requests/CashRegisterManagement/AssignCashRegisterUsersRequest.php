<?php

namespace App\Http\Requests\CashRegisterManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignCashRegisterUsersRequest extends FormRequest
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
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
            'user_encrypted_ids' => ['present', 'array'],
            'user_encrypted_ids.*' => ['required', 'string', 'distinct', 'max:500'],
        ];
    }
}
