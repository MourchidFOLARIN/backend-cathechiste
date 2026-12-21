<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = Enrollment::query()->find($this->integer('enrollment_id'));

        if ($enrollment === null) {
            return $this->user()?->can('create', Attendance::class) ?? false;
        }

        return $this->user()?->can('recordFor', [Attendance::class, $enrollment]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'catechesis_session_id' => ['nullable', 'integer', 'exists:catechesis_sessions,id', 'required_without:mass_id'],
            'mass_id' => ['nullable', 'integer', 'exists:masses,id', 'required_without:catechesis_session_id'],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'justification_reason' => ['nullable', 'required_if:status,excused', 'string', 'max:1000'],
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
            'enrollment_id.required' => 'L\'inscription est obligatoire.',
            'status.required' => 'Le statut de présence est obligatoire.',
            'justification_reason.required_if' => 'Le motif est obligatoire pour une absence justifiée.',
            'catechesis_session_id.required_without' => 'Indiquez une séance ou une messe.',
            'mass_id.required_without' => 'Indiquez une séance ou une messe.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'enrollment_id' => ['description' => 'Identifiant de l\'inscription.', 'example' => 1],
            'catechesis_session_id' => ['description' => 'Identifiant de la séance.', 'example' => 1],
            'mass_id' => ['description' => 'Identifiant de la messe.', 'example' => 1],
            'status' => ['description' => 'Présent, absent ou absent justifié.', 'example' => 'present'],
            'justification_reason' => ['description' => 'Motif si absence justifiée.', 'example' => 'Maladie'],
            'client_uuid' => ['description' => 'Identifiant unique généré côté client.', 'example' => '550e8400-e29b-41d4-a716-446655440000'],
            'reason' => ['description' => 'Motif obligatoire en cas de modification après saisie initiale.', 'example' => 'Erreur de saisie'],
        ];
    }
}
