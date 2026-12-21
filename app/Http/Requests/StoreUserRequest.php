<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class), Rule::notIn([UserRole::Catechumene->value])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'username.required' => 'L\'identifiant est obligatoire.',
            'username.unique' => 'Cet identifiant est déjà utilisé.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.not_in' => 'Les comptes catéchumènes sont créés à l\'inscription.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Nom complet.',
                'example' => 'Marie Catéchiste',
            ],
            'username' => [
                'description' => 'Identifiant unique (lettres, chiffres, point, tiret, underscore).',
                'example' => 'marie.catechiste',
            ],
            'email' => [
                'description' => 'Adresse e-mail facultative.',
                'example' => 'marie@paroisse.test',
            ],
            'role' => [
                'description' => 'Rôle du compte. Valeurs : catechiste, responsable_local, cure_principal, directeur_paroissial, admin_technique.',
                'example' => 'catechiste',
            ],
            'reason' => [
                'description' => 'Motif de l\'action, obligatoire pour le compte partagé du Directeur.',
                'example' => 'Nomination pour l\'année en cours.',
            ],
        ];
    }
}
