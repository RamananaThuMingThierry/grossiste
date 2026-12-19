<?php

namespace App\Http\Requests\CustomerReturnManagement;

use Illuminate\Foundation\Http\FormRequest;

class CustomerReturnActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/verify') ? 'customer_returns.verify' : 'customer_returns.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
