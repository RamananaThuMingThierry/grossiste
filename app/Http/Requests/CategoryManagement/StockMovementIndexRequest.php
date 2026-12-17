<?php

namespace App\Http\Requests\CategoryManagement;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

class StockMovementIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<Enum|In|string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'warehouse_code' => ['nullable', 'string', 'max:30'],
            'user_encrypted_id' => ['nullable', 'string', 'max:500'],
            'type' => ['nullable', Rule::enum(StockMovementType::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ];
    }
}
