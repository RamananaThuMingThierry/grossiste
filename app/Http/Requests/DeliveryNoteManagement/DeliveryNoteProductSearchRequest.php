<?php

namespace App\Http\Requests\DeliveryNoteManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryNoteProductSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('delivery_notes.create') ?? false)
            || ($this->user()?->can('delivery_notes.update') ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['search' => ['required', 'string', 'min:2', 'max:100']];
    }
}
