<?php

namespace App\Http\Requests\CustomerReturnManagement;

use App\Enums\CustomerReturnStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerReturnIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customer_returns.view') ?? false;
    }

    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::enum(CustomerReturnStatus::class)], 'date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date', 'after_or_equal:date_from'], 'page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', 'integer', 'min:10', 'max:100']];
    }
}
