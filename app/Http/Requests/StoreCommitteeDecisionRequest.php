<?php

namespace App\Http\Requests;

use App\Enums\Decision;
use App\Models\Deliberation;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommitteeDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $enrollment instanceof Enrollment
            && ($this->user()?->can('recordCommittee', [Deliberation::class, $enrollment]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(Decision::class)],
            'committee_meeting_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'La décision du comité est obligatoire.',
            'committee_meeting_on.required' => 'La date de la réunion du comité est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'decision' => ['description' => 'admis ou refuse.', 'example' => 'admis'],
            'committee_meeting_on' => ['description' => 'Date de la réunion du comité.', 'example' => '2027-06-15'],
            'reason' => ['description' => 'Motif obligatoire si la décision diffère de la proposition automatique.', 'example' => 'Progression constatée en comité.'],
        ];
    }
}
