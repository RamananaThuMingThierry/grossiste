<?php

namespace App\Http\Requests\CashSessionManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloseCashSessionRequest extends FormRequest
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
            'cash_session_count_encrypted_id' => ['required', 'string', 'max:500'],
            'closing_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
