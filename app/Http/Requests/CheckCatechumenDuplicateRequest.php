<?php

namespace App\Http\Requests;

use App\Models\Catechumen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckCatechumenDuplicateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('checkDuplicate', Catechumen::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'last_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'last_name.required' => 'Le nom est obligatoire.',
            'birth_date.required' => 'La date de naissance est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'last_name' => [
                'description' => 'Nom de famille à comparer.',
                'example' => 'Koffi',
            ],
            'birth_date' => [
                'description' => 'Date de naissance.',
                'example' => '2014-04-12',
            ],
        ];
    }
}
