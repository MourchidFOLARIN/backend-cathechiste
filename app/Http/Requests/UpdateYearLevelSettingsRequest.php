<?php

namespace App\Http\Requests;

use App\Models\CatechesisYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateYearLevelSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $year = $this->route('year') ?? $this->route('catechesis_year');

        return $year instanceof CatechesisYear
            && ($this->user()?->can('configureSettings', $year) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.level_id' => ['required', 'integer', 'exists:levels,id'],
            'settings.*.min_average' => ['required', 'numeric', 'min:0', 'max:20'],
            'settings.*.min_attendance_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.*.session_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.*.mass_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.*.default_coefficient' => ['required', 'numeric', 'min:0.1', 'max:20'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Le motif est obligatoire pour le compte partagé du Directeur.',
        ];
    }
}
