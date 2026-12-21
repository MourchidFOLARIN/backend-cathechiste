<?php

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Evaluation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'title' => ['required', 'string', 'max:255'],
            'held_on' => ['required', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'coefficient' => ['nullable', 'numeric', 'min:0.1', 'max:20'],
            'level_ids' => ['nullable', 'array'],
            'level_ids.*' => ['integer', 'exists:levels,id'],
            'catechesis_class_ids' => ['nullable', 'array'],
            'catechesis_class_ids.*' => ['integer', 'exists:catechesis_classes,id'],
            'reason' => [Rule::requiredIf(fn () => $this->user()?->role->requiresActionReason() ?? false), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'L\'intitulé de l\'évaluation est obligatoire.',
            'held_on.required' => 'La date de l\'évaluation est obligatoire.',
            'catechesis_year_id.required' => 'L\'année est obligatoire.',
            'reason.required' => 'Le motif est obligatoire pour le compte partagé du Directeur.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_year_id' => ['description' => 'Année de catéchèse.', 'example' => 1],
            'title' => ['description' => 'Intitulé du devoir.', 'example' => 'Devoir n°1'],
            'held_on' => ['description' => 'Date de l\'évaluation.', 'example' => '2026-11-15'],
            'max_score' => ['description' => 'Barème, 20 par défaut.', 'example' => 20],
            'coefficient' => ['description' => 'Coefficient.', 'example' => 1],
            'level_ids' => ['description' => 'Niveaux concernés.', 'example' => [1, 2]],
            'catechesis_class_ids' => ['description' => 'Classes concernées.', 'example' => [1]],
            'reason' => ['description' => 'Motif de planification.', 'example' => 'Calendrier du premier trimestre'],
        ];
    }
}
