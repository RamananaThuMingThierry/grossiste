<?php

namespace App\Http\Requests\PackagingStockManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PackagingStockIndexRequest extends FormRequest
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
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'warehouse_encrypted_id' => ['nullable', 'string', 'max:500'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
        ];
    }
}
