<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operations' => ['required', 'array', 'min:1', 'max:200'],
            'operations.*.resource' => ['required', Rule::in(['session', 'mass', 'attendance', 'grade'])],
            'operations.*.client_uuid' => ['required', 'uuid'],
            'operations.*.client_updated_at' => ['required', 'date'],
            'operations.*.reason' => ['nullable', 'string', 'max:1000'],
            'operations.*.payload' => ['required', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operations.required' => 'La liste des opérations à synchroniser est obligatoire.',
            'operations.*.client_uuid.required' => 'Chaque saisie hors-ligne doit fournir un client_uuid.',
            'operations.*.client_updated_at.required' => 'Chaque saisie hors-ligne doit fournir client_updated_at.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'operations' => ['description' => 'Saisies hors-ligne à rejouer.'],
            'operations.*.resource' => ['description' => 'session, mass, attendance ou grade.', 'example' => 'attendance'],
            'operations.*.client_uuid' => ['description' => 'Identifiant unique client.', 'example' => '550e8400-e29b-41d4-a716-446655440000'],
            'operations.*.client_updated_at' => ['description' => 'Horodatage client.', 'example' => '2026-10-04T08:15:00Z'],
            'operations.*.payload' => ['description' => 'Données de la saisie.'],
            'operations.*.reason' => ['description' => 'Motif si la saisie modifie une donnée déjà enregistrée.', 'example' => 'Correction hors-ligne'],
        ];
    }
}
