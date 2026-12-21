<?php

namespace App\Http\Requests;

use App\Models\CatechesisClass;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransferEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');
        $destination = CatechesisClass::query()->find($this->integer('catechesis_class_id'));

        if (! $enrollment instanceof Enrollment) {
            return false;
        }

        if ($destination === null) {
            return $this->user()?->can('transfer', $enrollment) ?? false;
        }

        return $this->user()?->can('transferToClass', [$enrollment, $destination]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechesis_class_id' => ['required', 'integer', 'exists:catechesis_classes,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catechesis_class_id.required' => 'La classe de destination est obligatoire.',
            'reason.required' => 'Le motif du transfert est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'catechesis_class_id' => [
                'description' => 'Identifiant de la classe de destination.',
                'example' => 2,
            ],
            'reason' => [
                'description' => 'Motif du transfert.',
                'example' => 'Changement de station.',
            ],
        ];
    }
}
