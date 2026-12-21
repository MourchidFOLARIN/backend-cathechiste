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
}
