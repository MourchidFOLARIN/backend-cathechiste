<?php

namespace App\Http\Requests;

use App\Models\CatechesisYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LaunchCatechesisYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $year = $this->route('year') ?? $this->route('catechesis_year');

        return $year instanceof CatechesisYear
            && ($this->user()?->can('launch', $year) ?? false);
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
}
