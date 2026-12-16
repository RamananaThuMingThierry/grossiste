<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeleteProductUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view')
            && $this->user()->can('categories.update')
            && $this->user()->can('categories.delete');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'product_unit_encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
