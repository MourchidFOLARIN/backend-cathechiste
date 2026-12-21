<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role->hasPedagogicalAccess() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catechesis_year_id' => ['nullable', 'integer', 'exists:catechesis_years,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'level_id' => ['nullable', 'integer', 'exists:levels,id'],
            'catechesis_class_id' => ['nullable', 'integer', 'exists:catechesis_classes,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catechesis_year_id.exists' => 'L\'année de catéchèse demandée est introuvable.',
            'site_id.exists' => 'Le site demandé est introuvable.',
            'level_id.exists' => 'Le niveau demandé est introuvable.',
            'catechesis_class_id.exists' => 'La classe demandée est introuvable.',
        ];
    }

    /**
     * @return array{catechesis_year_id: int|null, site_id: int|null, level_id: int|null, catechesis_class_id: int|null}
     */
    public function filters(): array
    {
        return [
            'catechesis_year_id' => $this->integer('catechesis_year_id') ?: null,
            'site_id' => $this->integer('site_id') ?: null,
            'level_id' => $this->integer('level_id') ?: null,
            'catechesis_class_id' => $this->integer('catechesis_class_id') ?: null,
        ];
    }
}
