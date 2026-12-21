<?php

namespace App\Http\Requests;

use App\Enums\SiteType;
use App\Models\Site;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $site = $this->route('site');

        return $site instanceof Site
            && ($this->user()?->can('update', $site) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', Rule::enum(SiteType::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Nom du site.',
                'example' => 'Station Sainte Rita',
            ],
            'type' => [
                'description' => 'Type de site. Valeurs : paroisse, station.',
                'example' => 'station',
            ],
            'address' => [
                'description' => 'Adresse postale.',
                'example' => 'Quartier Zogbo, Cotonou',
            ],
            'is_active' => [
                'description' => 'Indique si le site est actif.',
                'example' => true,
            ],
        ];
    }
}
