<?php

namespace App\Http\Requests\CustomerManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomerIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return ($this->user()?->can('customers.view') ?? false)
            || ($this->user()?->can('cash_sessions.view') ?? false);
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
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'in:code,name,created_at,is_active'],
            'sort_direction' => ['nullable', 'in:asc,desc'],
            'customer_type_code' => ['nullable', 'string', 'max:50'],
            'customer_group_code' => ['nullable', 'string', 'max:50'],
        ];
    }
}
