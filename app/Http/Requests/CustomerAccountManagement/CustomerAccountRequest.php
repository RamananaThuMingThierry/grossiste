<?php

namespace App\Http\Requests\CustomerAccountManagement;

use Illuminate\Foundation\Http\FormRequest;

class CustomerAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('customers.update') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('put');

        return [
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'account_encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'currency' => [$isUpdate ? 'prohibited' : 'required', 'string', 'size:3'],
            'is_active' => [$isUpdate ? 'required' : 'prohibited', 'boolean'],
        ];
    }
}
