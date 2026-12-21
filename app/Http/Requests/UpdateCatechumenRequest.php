<?php

namespace App\Http\Requests;

use App\Enums\Sex;
use App\Models\Catechumen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCatechumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $catechumen = $this->route('catechumen');

        return $catechumen instanceof Catechumen
            && ($this->user()?->can('update', $catechumen) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'first_names' => ['sometimes', 'required', 'string', 'max:255'],
            'birth_date' => ['sometimes', 'required', 'date', 'before:today'],
            'birth_place' => ['sometimes', 'required', 'string', 'max:255'],
            'sex' => ['sometimes', 'required', Rule::enum(Sex::class)],
            'guardian_contact' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_baptized' => ['sometimes', 'boolean'],
            'baptism_date' => ['nullable', 'date'],
            'baptism_parish' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'last_name' => [
                'description' => 'Nom de famille.',
                'example' => 'Koffi',
            ],
            'first_names' => [
                'description' => 'Prénoms.',
                'example' => 'Awa Marie',
            ],
            'birth_date' => [
                'description' => 'Date de naissance.',
                'example' => '2014-04-12',
            ],
            'birth_place' => [
                'description' => 'Lieu de naissance.',
                'example' => 'Cotonou',
            ],
            'sex' => [
                'description' => 'Sexe. Valeurs : M, F.',
                'example' => 'F',
            ],
            'guardian_contact' => [
                'description' => 'Contact du parent ou tuteur.',
                'example' => '97000000',
            ],
            'email' => [
                'description' => 'Adresse e-mail.',
                'example' => 'awa.koffi@example.test',
            ],
            'is_baptized' => [
                'description' => 'Indique si le catéchumène est baptisé.',
                'example' => true,
            ],
            'baptism_date' => [
                'description' => 'Date de baptême.',
                'example' => '2014-06-01',
            ],
            'baptism_parish' => [
                'description' => 'Paroisse de baptême.',
                'example' => 'Saint Michel',
            ],
            'photo' => [
                'description' => 'Nouvelle photo d\'identité.',
            ],
        ];
    }
}
