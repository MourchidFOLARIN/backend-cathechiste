<?php

namespace App\Http\Requests;

use App\Models\CatechesisYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloseYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $year = $this->route('year');

        return $year instanceof CatechesisYear
            && ($this->user()?->can('close', $year) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'reason' => ['description' => 'Motif de clôture.', 'example' => 'Clôture annuelle après validation paroissiale.'],
        ];
    }
}
