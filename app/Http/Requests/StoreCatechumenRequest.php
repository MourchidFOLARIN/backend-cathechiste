<?php

namespace App\Http\Requests;

use App\Enums\Sex;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatechumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! ($this->user()?->can('create', Catechumen::class) ?? false)) {
            return false;
        }

        $class = CatechesisClass::query()->find($this->integer('catechesis_class_id'));

        if ($class === null) {
            return true;
        }

        return $this->user()?->can('createInClass', [Catechumen::class, $class]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'last_name' => ['required', 'string', 'max:255'],
            'first_names' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'birth_place' => ['required', 'string', 'max:255'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'guardian_contact' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_baptized' => ['required', 'boolean'],
            'baptism_date' => ['nullable', 'date', 'required_if:is_baptized,true'],
            'baptism_parish' => ['nullable', 'string', 'max:255'],
            'catechesis_class_id' => ['required', 'integer', 'exists:catechesis_classes,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'acknowledge_duplicates' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'last_name.required' => 'Le nom est obligatoire.',
            'first_names.required' => 'Les prénoms sont obligatoires.',
            'birth_date.required' => 'La date de naissance est obligatoire.',
            'birth_place.required' => 'Le lieu de naissance est obligatoire.',
            'sex.required' => 'Le sexe est obligatoire.',
            'guardian_contact.required' => 'Le contact du parent ou tuteur est obligatoire.',
            'is_baptized.required' => 'Le statut baptisé est obligatoire.',
            'catechesis_class_id.required' => 'La classe est obligatoire.',
            'photo.image' => 'La photo doit être une image.',
        ];
    }
}
