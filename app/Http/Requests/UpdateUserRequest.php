<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends StoreUserRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
        ];

        if ($user->isAdmin()) {
            $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)];
        } else {
            $rules['username'] = ['required', 'string', 'min:3', 'max:50', 'regex:/\A[a-z0-9._-]+\z/', Rule::unique('users')->ignore($user)];
        }

        return $rules;
    }
}
