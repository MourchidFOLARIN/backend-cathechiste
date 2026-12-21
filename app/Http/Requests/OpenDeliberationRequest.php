<?php

namespace App\Http\Requests;

use App\Models\Deliberation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OpenDeliberationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('open', Deliberation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'catechesis_class_id' => ['nullable', 'integer', 'exists:catechesis_classes,id'],
            'level_id' => ['nullable', 'integer', 'exists:levels,id'],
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

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_year_id' => ['description' => 'Année concernée.', 'example' => 1],
            'catechesis_class_id' => ['description' => 'Classe éventuellement ciblée.', 'example' => 1],
            'level_id' => ['description' => 'Niveau éventuellement ciblé.', 'example' => 1],
            'reason' => ['description' => 'Motif d\'ouverture.', 'example' => 'Ouverture de la délibération annuelle.'],
        ];
    }
}
