<?php

namespace App\Http\Requests;

use App\Enums\GradeStatus;
use App\Models\Enrollment;
use App\Models\Grade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = Enrollment::query()->find($this->integer('enrollment_id'));

        if ($enrollment === null) {
            return $this->user()?->can('create', Grade::class) ?? false;
        }

        return $this->user()?->can('recordFor', [Grade::class, $enrollment]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'evaluation_id' => ['required', 'integer', 'exists:evaluations,id'],
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'status' => ['nullable', Rule::enum(GradeStatus::class)],
            'score' => ['nullable', 'numeric', 'min:0', 'required_unless:status,absent'],
            'client_uuid' => ['nullable', 'uuid'],
            'client_updated_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evaluation_id.required' => 'L\'évaluation est obligatoire.',
            'enrollment_id.required' => 'L\'inscription est obligatoire.',
            'score.required_unless' => 'La note est obligatoire sauf en cas d\'absence à l\'évaluation.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'evaluation_id' => ['description' => 'Identifiant de l\'évaluation.', 'example' => 1],
            'enrollment_id' => ['description' => 'Identifiant de l\'inscription.', 'example' => 1],
            'score' => ['description' => 'Note obtenue.', 'example' => 14.5],
            'status' => ['description' => 'graded ou absent.', 'example' => 'graded'],
            'client_uuid' => ['description' => 'Identifiant unique généré côté client.', 'example' => '550e8400-e29b-41d4-a716-446655440000'],
            'reason' => ['description' => 'Motif obligatoire en cas de modification après saisie initiale.', 'example' => 'Erreur de saisie'],
        ];
    }
}
