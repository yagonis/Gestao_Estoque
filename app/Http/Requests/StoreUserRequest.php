<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['email', 'username'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::lower($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'employee', 'user'])],
            'email' => ['exclude_unless:role,admin', 'required', 'email', 'max:255', Rule::unique('users')],
            'username' => ['exclude_if:role,admin', 'required', 'string', 'min:3', 'max:50', 'regex:/\A[a-z0-9._-]+\z/', Rule::unique('users')],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }
}
