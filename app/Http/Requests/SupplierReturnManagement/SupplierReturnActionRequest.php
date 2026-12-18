<?php

namespace App\Http\Requests\SupplierReturnManagement;

use Illuminate\Foundation\Http\FormRequest;

class SupplierReturnActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/verify') ? 'supplier_returns.verify' : 'supplier_returns.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['encrypted_id' => ['required', 'string', 'max:500']];
    }
}
