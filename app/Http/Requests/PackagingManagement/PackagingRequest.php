<?php

namespace App\Http\Requests\PackagingManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class PackagingRequest extends FormRequest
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
            'encrypted_id' => [$this->isMethod('put') ? 'required' : 'prohibited', 'string', 'max:500'],
            'packaging_type_encrypted_id' => ['required', 'string', 'max:500'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'size' => ['nullable', 'string', 'max:30'],
            'material' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', File::image()->max(2 * 1024)],
            'is_reusable' => ['required', 'boolean'],
            'is_returnable' => ['required', 'boolean'],
            'is_deposit_required' => ['required', 'boolean'],
            'deposit_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'deposit_change_reason' => ['nullable', 'string', 'max:1000'],
            'cost_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
