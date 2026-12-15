<?php

namespace App\Http\Requests\PackagingInventoryManagement;

use App\Enums\PackagingInventoryStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackagingInventoryIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::in(array_map(fn (PackagingInventoryStatus $status): string => $status->value, PackagingInventoryStatus::cases()))],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
        ];
    }
}
