<?php

namespace App\Http\Requests;

use App\Enums\Decision;
use App\Models\Deliberation;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCureDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $enrollment instanceof Enrollment
            && ($this->user()?->can('recordCure', [Deliberation::class, $enrollment]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(Decision::class)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Le motif est obligatoire pour recaler une décision (RG-04).',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'decision' => ['description' => 'admis ou refuse.', 'example' => 'refuse'],
            'reason' => ['description' => 'Motif obligatoire du recalage.', 'example' => 'Absences répétées non prises en compte.'],
        ];
    }
}
