<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');

        return $attendance instanceof Attendance
            && ($this->user()?->can('update', $attendance) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'justification_reason' => ['nullable', 'required_if:status,excused', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'max:1000'],
            'client_updated_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Le statut de présence est obligatoire.',
            'justification_reason.required_if' => 'Le motif est obligatoire pour une absence justifiée.',
            'reason.required' => 'Le motif est obligatoire pour modifier une présence après la saisie initiale (RG-04).',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'status' => ['description' => 'Nouveau statut.', 'example' => 'excused'],
            'justification_reason' => ['description' => 'Motif de l\'absence justifiée.', 'example' => 'Certificat médical'],
            'reason' => ['description' => 'Motif de la correction (RG-04).', 'example' => 'Erreur de saisie initiale'],
        ];
    }
}
