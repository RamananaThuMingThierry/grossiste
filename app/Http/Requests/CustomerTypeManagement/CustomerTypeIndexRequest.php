<?php

namespace App\Http\Requests\CustomerTypeManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomerTypeIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('customer_types.view') ?? false;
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
            'status' => ['nullable', 'in:active,inactive'],
            'trashed' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
            'sort_by' => ['nullable', 'in:code,name,is_active,sort_order'],
            'sort_direction' => ['nullable', 'in:asc,desc'],
        ];
    }
}
