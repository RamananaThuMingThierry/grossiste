<?php

namespace App\Http\Requests\StockAlertManagement;

use App\Enums\StockAlertSeverity;
use App\Enums\StockAlertType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAlertIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'warehouse_encrypted_id' => ['nullable', 'string', 'max:500'],
            'type' => ['nullable', Rule::enum(StockAlertType::class)],
            'severity' => ['nullable', Rule::enum(StockAlertSeverity::class)],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
