<?php

namespace App\Http\Requests;

use App\Models\CatechesisYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCatechesisYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $year = $this->route('year') ?? $this->route('catechesis_year');

        return $year instanceof CatechesisYear
            && ($this->user()?->can('update', $year) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $year = $this->route('year') ?? $this->route('catechesis_year');
        $yearId = $year instanceof CatechesisYear ? $year->id : $year;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('catechesis_years', 'name')->ignore($yearId)],
            'starts_on' => ['sometimes', 'required', 'date'],
            'ends_on' => ['sometimes', 'required', 'date', 'after:starts_on'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Nom de l\'année.',
                'example' => '2026-2027',
            ],
            'starts_on' => [
                'description' => 'Date de début.',
                'example' => '2026-09-01',
            ],
            'ends_on' => [
                'description' => 'Date de fin.',
                'example' => '2027-07-31',
            ],
            'reason' => [
                'description' => 'Motif de la modification.',
                'example' => 'Ajustement du calendrier.',
            ],
        ];
    }
}
