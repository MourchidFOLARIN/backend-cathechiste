<?php

namespace App\Http\Requests;

use App\Models\EnrollmentResult;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecalculateResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('recalculate', EnrollmentResult::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['nullable', 'integer', 'exists:catechesis_years,id'],
            'catechesis_class_id' => ['nullable', 'integer', 'exists:catechesis_classes,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'level_id' => ['nullable', 'integer', 'exists:levels,id'],
            'enrollment_id' => ['nullable', 'integer', 'exists:enrollments,id'],
            'official' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_year_id' => ['description' => 'Année à recalculer.', 'example' => 1],
            'catechesis_class_id' => ['description' => 'Classe éventuellement ciblée.', 'example' => 1],
            'enrollment_id' => ['description' => 'Inscription éventuellement ciblée.', 'example' => 1],
            'official' => ['description' => 'Enregistrer le résultat comme officiel.', 'example' => false],
            'reason' => ['description' => 'Motif du recalcul.', 'example' => 'Simulation avant délibération.'],
        ];
    }
}
