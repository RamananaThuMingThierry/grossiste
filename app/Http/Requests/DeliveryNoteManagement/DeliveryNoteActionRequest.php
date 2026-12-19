<?php

namespace App\Http\Requests\DeliveryNoteManagement;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryNoteActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('delivery_notes.validate') ?? false)
            || ($this->user()?->can('delivery_notes.cancel') ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
            'cancellation_reason' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
