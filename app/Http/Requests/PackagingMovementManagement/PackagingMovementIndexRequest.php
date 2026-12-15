<?php

namespace App\Http\Requests\PackagingMovementManagement;

use App\Enums\PackagingCondition;
use App\Enums\PackagingMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackagingMovementIndexRequest extends FormRequest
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
            'type' => ['nullable', Rule::in(array_map(fn (PackagingMovementType $type): string => $type->value, PackagingMovementType::cases()))],
            'condition' => ['nullable', Rule::in(array_map(fn (PackagingCondition $condition): string => $condition->value, PackagingCondition::cases()))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
        ];
    }
}
