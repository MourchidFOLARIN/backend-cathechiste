<?php

namespace App\Http\Requests;

use App\Models\CatechesisClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCatechesisClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        $class = $this->route('class') ?? $this->route('catechesis_class');

        return $class instanceof CatechesisClass
            && ($this->user()?->can('update', $class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $class = $this->route('class') ?? $this->route('catechesis_class');
        $classId = $class instanceof CatechesisClass ? $class->id : $class;
        $yearId = $this->integer('catechesis_year_id') ?: ($class instanceof CatechesisClass ? $class->catechesis_year_id : null);
        $siteId = $this->integer('site_id') ?: ($class instanceof CatechesisClass ? $class->site_id : null);
        $levelId = $this->integer('level_id') ?: ($class instanceof CatechesisClass ? $class->level_id : null);

        return [
            'catechesis_year_id' => ['sometimes', 'required', 'integer', 'exists:catechesis_years,id'],
            'site_id' => ['sometimes', 'required', 'integer', 'exists:sites,id'],
            'level_id' => ['sometimes', 'required', 'integer', 'exists:levels,id'],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('catechesis_classes', 'name')
                    ->ignore($classId)
                    ->where(fn ($query) => $query
                        ->where('catechesis_year_id', $yearId)
                        ->where('site_id', $siteId)
                        ->where('level_id', $levelId)),
            ],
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
                'description' => 'Nom de la classe.',
                'example' => '1ère année A',
            ],
        ];
    }
}
