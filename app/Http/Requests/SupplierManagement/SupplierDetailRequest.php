<?php

namespace App\Http\Requests\SupplierManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suppliers.view') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
