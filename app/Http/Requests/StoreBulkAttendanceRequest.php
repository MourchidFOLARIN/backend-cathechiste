<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Attendance::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_session_id' => ['nullable', 'integer', 'exists:catechesis_sessions,id', 'required_without:mass_id'],
            'mass_id' => ['nullable', 'integer', 'exists:masses,id', 'required_without:catechesis_session_id'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'records.*.justification_reason' => ['nullable', 'string', 'max:1000'],
            'records.*.client_uuid' => ['nullable', 'uuid'],
            'records.*.client_updated_at' => ['nullable', 'date'],
            'records.*.reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records.required' => 'La liste des présences est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_session_id' => ['description' => 'Séance concernée.', 'example' => 1],
            'mass_id' => ['description' => 'Messe concernée.', 'example' => 1],
            'records' => ['description' => 'Présences à enregistrer.'],
            'records.*.enrollment_id' => ['description' => 'Inscription.', 'example' => 1],
            'records.*.status' => ['description' => 'Statut.', 'example' => 'present'],
        ];
    }
}
