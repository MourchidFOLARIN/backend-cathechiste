<?php

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $evaluation = $this->route('evaluation');

        return $evaluation instanceof Evaluation
            && ($this->user()?->can('update', $evaluation) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'held_on' => ['sometimes', 'date'],
            'max_score' => ['sometimes', 'numeric', 'min:1', 'max:100'],
            'coefficient' => ['sometimes', 'numeric', 'min:0.1', 'max:20'],
            'level_ids' => ['nullable', 'array'],
            'level_ids.*' => ['integer', 'exists:levels,id'],
            'catechesis_class_ids' => ['nullable', 'array'],
            'catechesis_class_ids.*' => ['integer', 'exists:catechesis_classes,id'],
            'reason' => [Rule::requiredIf(fn () => $this->user()?->role->requiresActionReason() ?? false), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'title' => ['description' => 'Intitulé du devoir.', 'example' => 'Devoir n°1 bis'],
            'held_on' => ['description' => 'Date de l\'évaluation.', 'example' => '2026-11-16'],
            'coefficient' => ['description' => 'Coefficient.', 'example' => 2],
            'reason' => ['description' => 'Motif de modification.', 'example' => 'Report décidé en comité'],
        ];
    }
}
