<?php

namespace App\Http\Requests;

use App\Models\Mass;
use App\Models\Site;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMassRequest extends FormRequest
{
    public function authorize(): bool
    {
        $site = Site::query()->find($this->integer('site_id'));

        if ($site === null) {
            return $this->user()?->can('create', Mass::class) ?? false;
        }

        return $this->user()?->can('createOnSite', [Mass::class, $site]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'held_on' => ['required', 'date'],
            'label' => ['required', 'string', 'max:255'],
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
            'site_id.required' => 'Le site est obligatoire.',
            'catechesis_year_id.required' => 'L\'année est obligatoire.',
            'held_on.required' => 'La date de la messe est obligatoire.',
            'label.required' => 'Le libellé de la messe est obligatoire.',
            'reason.required' => 'Le motif est obligatoire pour le compte partagé du Directeur.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'site_id' => ['description' => 'Identifiant de la paroisse ou de la station.', 'example' => 1],
            'catechesis_year_id' => ['description' => 'Identifiant de l\'année.', 'example' => 1],
            'held_on' => ['description' => 'Date de la messe.', 'example' => '2026-10-05'],
            'label' => ['description' => 'Libellé de la célébration.', 'example' => 'Messe du dimanche'],
            'client_uuid' => ['description' => 'Identifiant unique généré côté client.', 'example' => '550e8400-e29b-41d4-a716-446655440000'],
        ];
    }
}
