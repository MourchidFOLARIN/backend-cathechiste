<?php

namespace App\Http\Requests;

use App\Models\Level;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $level = $this->route('level');

        return $level instanceof Level
            && ($this->user()?->can('update', $level) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $levelId = $this->route('level') instanceof Level ? $this->route('level')->id : $this->route('level');

        return [
            'number' => ['sometimes', 'required', 'integer', 'min:1', 'max:5', Rule::unique('levels', 'number')->ignore($levelId)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'number' => [
                'description' => 'Numéro du niveau (1 à 5).',
                'example' => 1,
            ],
            'name' => [
                'description' => 'Libellé du niveau.',
                'example' => 'Première année',
            ],
        ];
    }
}
