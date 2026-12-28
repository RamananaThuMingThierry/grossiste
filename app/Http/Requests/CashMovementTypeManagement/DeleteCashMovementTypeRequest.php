<?php

namespace App\Http\Requests\CashMovementTypeManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeleteCashMovementTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cash_movement_types.delete') ?? false;
    }

    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
