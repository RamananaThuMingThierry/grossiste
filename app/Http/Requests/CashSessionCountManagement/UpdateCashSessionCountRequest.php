<?php

namespace App\Http\Requests\CashSessionCountManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCashSessionCountRequest extends FormRequest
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
        return ['encrypted_id' => ['required', 'string', 'max:500'], 'items' => ['required', 'array', 'min:1'], 'items.*.denomination_encrypted_id' => ['required', 'string', 'max:500'], 'items.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'], 'notes' => ['nullable', 'string', 'max:5000']];
    }
}
