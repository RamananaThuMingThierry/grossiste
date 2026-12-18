<?php

namespace App\Http\Requests\PurchaseDashboardManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseDashboardIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('purchase_orders.view') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $today = today();

        $this->merge([
            'date_from' => $this->filled('date_from') ? $this->input('date_from') : $today->toDateString(),
            'date_to' => $this->filled('date_to') ? $this->input('date_to') : $today->toDateString(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
