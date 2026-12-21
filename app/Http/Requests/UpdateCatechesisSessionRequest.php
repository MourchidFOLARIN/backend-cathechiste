<?php

namespace App\Http\Requests;

use App\Enums\SessionStatus;
use App\Models\CatechesisSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCatechesisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('catechesis_session');

        return $session instanceof CatechesisSession
            && ($this->user()?->can('update', $session) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'held_on' => ['sometimes', 'date'],
            'theme' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::enum(SessionStatus::class)],
            'client_updated_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'held_on' => ['description' => 'Date de la séance.', 'example' => '2026-10-04'],
            'theme' => ['description' => 'Thème de la séance.', 'example' => 'Les sacrements'],
            'status' => ['description' => 'Statut de la séance.', 'example' => 'held'],
            'reason' => ['description' => 'Motif de la modification.', 'example' => 'Report de la séance.'],
        ];
    }
}
