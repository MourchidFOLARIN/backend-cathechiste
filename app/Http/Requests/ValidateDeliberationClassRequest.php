<?php

namespace App\Http\Requests;

use App\Models\Deliberation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ValidateDeliberationClassRequest extends FormRequest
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
            'catechesis_class_id' => ['required', 'integer', 'exists:catechesis_classes,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_class_id' => ['description' => 'Classe à valider.', 'example' => 1],
            'reason' => ['description' => 'Motif de validation.', 'example' => 'Validation de la classe après délibération.'],
        ];
    }
}
