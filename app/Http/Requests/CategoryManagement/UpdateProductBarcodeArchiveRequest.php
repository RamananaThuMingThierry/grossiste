<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductBarcodeArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('DELETE') ? 'categories.delete' : 'categories.restore';

        return $this->user()->can('categories.view')
            && $this->user()->can('categories.update')
            && $this->user()->can($permission);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'product_barcode_encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
