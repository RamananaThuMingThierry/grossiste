<?php

namespace App\Http\Requests\CashRegisterManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Throwable;

class CashRegisterRequest extends FormRequest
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
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');
        $registerId = null;
        if ($isUpdate && is_string($this->input('encrypted_id'))) {
            try {
                $decryptedId = Crypt::decryptString($this->input('encrypted_id'));
                $registerId = ctype_digit($decryptedId) ? (int) $decryptedId : null;
            } catch (Throwable) {
                $registerId = null;
            }
        }

        return [
            'encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:50', Rule::unique('cash_registers', 'code')->ignore($registerId)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'requires_closing_validation' => ['required', 'boolean'],
            'blind_count_enabled' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
