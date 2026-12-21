<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required_without_all:username,email', 'nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required_without_all' => 'L\'identifiant (nom d\'utilisateur ou e-mail) est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ];
    }

    public function identifier(): string
    {
        return (string) ($this->validated('identifier')
            ?: $this->validated('username')
            ?: $this->validated('email'));
    }
}
