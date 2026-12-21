<?php

namespace App\Http\Requests;

use App\Models\Mass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMassRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mass = $this->route('mass');

        return $mass instanceof Mass && ($this->user()?->can('update', $mass) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'held_on' => ['sometimes', 'date'],
            'label' => ['sometimes', 'string', 'max:255'],
            'client_updated_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'held_on' => ['description' => 'Date de la messe.', 'example' => '2026-10-05'],
            'label' => ['description' => 'Libellé de la célébration.', 'example' => 'Solennité de la Toussaint'],
            'reason' => ['description' => 'Motif de la modification.', 'example' => 'Correction du libellé.'],
        ];
    }
}
