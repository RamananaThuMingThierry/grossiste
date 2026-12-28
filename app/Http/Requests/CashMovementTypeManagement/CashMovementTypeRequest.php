<?php

namespace App\Http\Requests\CashMovementTypeManagement;

use App\Enums\CashMovementDirection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashMovementTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('put') ? 'cash_movement_types.update' : 'cash_movement_types.create';

        return $this->user()?->can($permission) ?? false;
    }

    public function rules(): array
    {
        return [
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
            'direction' => ['required', Rule::in(array_column(CashMovementDirection::cases(), 'value'))],
            'description' => ['nullable', 'string', 'max:10000'],
            'requires_reason' => ['required', 'boolean'],
            'requires_attachment' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
