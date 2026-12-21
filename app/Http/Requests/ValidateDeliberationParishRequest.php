<?php

namespace App\Http\Requests;

use App\Models\Deliberation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ValidateDeliberationParishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('validate', Deliberation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_year_id' => ['description' => 'Année concernée.', 'example' => 1],
            'reason' => ['description' => 'Motif de validation paroissiale.', 'example' => 'Validation de toute la paroisse.'],
        ];
    }
}
