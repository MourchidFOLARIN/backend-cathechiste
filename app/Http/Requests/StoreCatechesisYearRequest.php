<?php

namespace App\Http\Requests;

use App\Models\CatechesisYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCatechesisYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CatechesisYear::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:catechesis_years,name'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'settings' => ['nullable', 'array'],
            'settings.*.level_id' => ['required_with:settings', 'integer', 'exists:levels,id'],
            'settings.*.min_average' => ['required_with:settings', 'numeric', 'min:0', 'max:20'],
            'settings.*.min_attendance_rate' => ['required_with:settings', 'numeric', 'min:0', 'max:100'],
            'settings.*.session_weight' => ['required_with:settings', 'numeric', 'min:0', 'max:100'],
            'settings.*.mass_weight' => ['required_with:settings', 'numeric', 'min:0', 'max:100'],
            'settings.*.default_coefficient' => ['required_with:settings', 'numeric', 'min:0.1', 'max:20'],
            'excused_absence_rule' => ['nullable', 'in:excluded,present,absent'],
            'evaluation_absence_rule' => ['nullable', 'in:excluded,zero'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de l\'année est obligatoire.',
            'starts_on.required' => 'La date de début est obligatoire.',
            'ends_on.after' => 'La date de fin doit être postérieure à la date de début.',
            'reason.required' => 'Le motif est obligatoire pour le compte partagé du Directeur.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Nom de l\'année.',
                'example' => '2026-2027',
            ],
            'starts_on' => [
                'description' => 'Date de début.',
                'example' => '2026-09-01',
            ],
            'ends_on' => [
                'description' => 'Date de fin, postérieure à la date de début.',
                'example' => '2027-07-31',
            ],
            'settings' => [
                'description' => 'Paramètres pédagogiques par niveau.',
            ],
            'settings.*.level_id' => [
                'description' => 'Identifiant du niveau.',
                'example' => 1,
            ],
            'settings.*.min_average' => [
                'description' => 'Moyenne minimale sur 20.',
                'example' => 10,
            ],
            'settings.*.min_attendance_rate' => [
                'description' => 'Taux de présence minimal en pourcentage.',
                'example' => 70,
            ],
            'settings.*.session_weight' => [
                'description' => 'Poids des séances.',
                'example' => 60,
            ],
            'settings.*.mass_weight' => [
                'description' => 'Poids de la messe.',
                'example' => 40,
            ],
            'settings.*.default_coefficient' => [
                'description' => 'Coefficient par défaut.',
                'example' => 1,
            ],
            'reason' => [
                'description' => 'Motif de création.',
                'example' => 'Préparation de la nouvelle année.',
            ],
        ];
    }
}
