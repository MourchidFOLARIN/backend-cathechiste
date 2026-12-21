<?php

namespace App\Http\Requests;

use App\Enums\AssignmentType;
use App\Enums\UserRole;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Assignment::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AssignmentType::class)],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'catechesis_year_id' => ['required', 'integer', 'exists:catechesis_years,id'],
            'catechesis_class_id' => ['nullable', 'integer', 'exists:catechesis_classes,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = User::query()->find($this->integer('user_id'));
                $type = $this->enum('type', AssignmentType::class);

                if ($type === AssignmentType::Catechiste) {
                    if ($user?->role !== UserRole::Catechiste) {
                        $validator->errors()->add('user_id', 'L\'utilisateur nommé catéchiste doit avoir le rôle catéchiste.');
                    }
                    if (! $this->filled('catechesis_class_id')) {
                        $validator->errors()->add('catechesis_class_id', 'La classe est obligatoire pour un catéchiste.');
                    }
                }

                if ($type === AssignmentType::ResponsableLocal) {
                    if ($user?->role !== UserRole::ResponsableLocal) {
                        $validator->errors()->add('user_id', 'L\'utilisateur nommé responsable local doit avoir le rôle responsable local.');
                    }
                    if (! $this->filled('site_id')) {
                        $validator->errors()->add('site_id', 'Le site est obligatoire pour un responsable local.');
                    }
                }
            },
        ];
    }
}
