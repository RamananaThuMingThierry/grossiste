<?php

namespace App\Http\Requests\UserManagement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('role_names')) {
            $this->merge(['role_names' => []]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        return [
            'encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'name' => ['required', 'string', 'max:255'],
            'matricule' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['ACTIVE', 'PENDING', 'BLOCKED'])],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'role_names' => [
                'present',
                'array',
                Rule::when(! $isUpdate && $this->user()?->can('users.assign_roles'), ['min:1']),
            ],
            'role_names.*' => ['required', 'string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }
}
