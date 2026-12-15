<?php

namespace App\Http\Requests\PackagingAlertManagement;

use App\Enums\PackagingAlertSeverity;
use App\Enums\PackagingAlertType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackagingAlertIndexRequest extends FormRequest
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
            'type' => ['nullable', Rule::in(array_map(fn (PackagingAlertType $type): string => $type->value, PackagingAlertType::cases()))],
            'severity' => ['nullable', Rule::in(array_map(fn (PackagingAlertSeverity $severity): string => $severity->value, PackagingAlertSeverity::cases()))],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ];
    }
}
