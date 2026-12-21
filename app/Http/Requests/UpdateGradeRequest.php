<?php

namespace App\Http\Requests;

use App\Enums\GradeStatus;
use App\Models\Grade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $grade = $this->route('grade');

        return $grade instanceof Grade && ($this->user()?->can('update', $grade) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(GradeStatus::class)],
            'score' => ['nullable', 'numeric', 'min:0'],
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
            'reason.required' => 'Le motif est obligatoire pour modifier une note après la saisie initiale (RG-04).',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'score' => ['description' => 'Nouvelle note.', 'example' => 15],
            'status' => ['description' => 'graded ou absent.', 'example' => 'graded'],
            'reason' => ['description' => 'Motif de la correction (RG-04).', 'example' => 'Erreur de saisie'],
        ];
    }
}
