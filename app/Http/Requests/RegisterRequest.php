<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public const RESERVED = ['admin', 'administrator', 'moderator', 'system'];

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->string('email'))),
            'username_key' => Str::lower((string) $this->string('username')),
        ]);
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:24', 'regex:/^[A-Za-z0-9_]+$/D'],
            'username_key' => [Rule::notIn(self::RESERVED), Rule::unique('users')],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')],
            'password' => ['required', 'string', 'min:8', 'max:1024'],
        ];
    }

    public function messages(): array
    {
        return [
            'username_key.unique' => 'That username is already taken.',
            'username_key.not_in' => 'Please choose a different username.',
            'email.unique' => 'Try logging in or resetting your password with that address.',
        ];
    }
}
