<?php

namespace App\Http\Requests\CashSessionCountManagement;

use App\Enums\CashCountType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashSessionCountRequest extends FormRequest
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
        return ['cash_session_encrypted_id' => ['required', 'string', 'max:500'], 'type' => ['required', Rule::enum(CashCountType::class)], 'notes' => ['nullable', 'string', 'max:5000']];
    }
}
