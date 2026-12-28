<?php

namespace App\Http\Requests\Central\Ministerio;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreMinisterioUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->hasPermissionTo('tenants.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome é obrigatório.',
            'email.required' => 'O email é obrigatório.',
            'email.email' => 'Introduza um email válido.',
            'email.unique' => 'Este email já está registado.',
            'password.required' => 'A palavra-passe é obrigatória.',
            'password.confirmed' => 'As palavras-passe não coincidem.',
        ];
    }
}
