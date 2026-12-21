<?php

namespace App\Http\Requests;

use App\Models\CatechesisClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatechesisClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CatechesisClass::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'level_id' => ['required', 'integer', 'exists:levels,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('catechesis_classes', 'name')->where(fn ($query) => $query
                    ->where('catechesis_year_id', $this->integer('catechesis_year_id'))
                    ->where('site_id', $this->integer('site_id'))
                    ->where('level_id', $this->integer('level_id'))),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la classe est obligatoire.',
            'catechesis_year_id.required' => 'L\'année est obligatoire.',
            'site_id.required' => 'Le site est obligatoire.',
            'level_id.required' => 'Le niveau est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_year_id' => [
                'description' => 'Identifiant de l\'année de catéchèse.',
                'example' => 1,
            ],
            'site_id' => [
                'description' => 'Identifiant du site.',
                'example' => 1,
            ],
            'level_id' => [
                'description' => 'Identifiant du niveau.',
                'example' => 1,
            ],
            'name' => [
                'description' => 'Nom de la classe, unique pour l\'année, le site et le niveau.',
                'example' => '1ère année A',
            ],
        ];
    }
}
