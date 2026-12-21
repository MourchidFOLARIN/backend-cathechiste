<?php

namespace App\Http\Requests;

use App\Models\Level;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Level::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'number' => ['required', 'integer', 'min:1', 'max:5', 'unique:levels,number'],
            'name' => ['required', 'string', 'max:255'],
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
