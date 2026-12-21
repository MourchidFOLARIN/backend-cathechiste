<?php

namespace App\Http\Requests;

use App\Enums\SessionStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatechesisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $class = CatechesisClass::query()->find($this->integer('catechesis_class_id'));

        if ($class === null) {
            return $this->user()?->can('create', CatechesisSession::class) ?? false;
        }

        return $this->user()?->can('createInClass', [CatechesisSession::class, $class]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_class_id' => ['required', 'integer', 'exists:catechesis_classes,id'],
            'held_on' => ['required', 'date'],
            'theme' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(SessionStatus::class)],
            'client_uuid' => ['nullable', 'uuid'],
            'client_updated_at' => ['nullable', 'date'],
            'reason' => [Rule::requiredIf(fn () => $this->user()?->role->requiresActionReason() ?? false), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catechesis_class_id.required' => 'La classe est obligatoire.',
            'held_on.required' => 'La date de la séance est obligatoire.',
            'reason.required' => 'Le motif est obligatoire pour le compte partagé du Directeur.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_class_id' => ['description' => 'Identifiant de la classe.', 'example' => 1],
            'held_on' => ['description' => 'Date de la séance.', 'example' => '2026-10-04'],
            'theme' => ['description' => 'Thème de la séance.', 'example' => 'Le Credo'],
            'status' => ['description' => 'Statut de la séance.', 'example' => 'planned'],
            'client_uuid' => ['description' => 'Identifiant unique généré côté client pour l\'idempotence.', 'example' => '550e8400-e29b-41d4-a716-446655440000'],
            'client_updated_at' => ['description' => 'Horodatage de la saisie côté client.', 'example' => '2026-10-04T08:00:00Z'],
            'reason' => ['description' => 'Motif de l\'action.', 'example' => 'Planification de la séance.'],
        ];
    }
}
