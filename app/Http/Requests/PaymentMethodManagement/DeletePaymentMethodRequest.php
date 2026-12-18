<?php

namespace App\Http\Requests\PaymentMethodManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeletePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payment_methods.delete') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
