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
}
