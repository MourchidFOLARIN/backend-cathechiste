<?php

namespace App\Http\Requests;

use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! ($this->user()?->can('create', Enrollment::class) ?? false)) {
            return false;
        }

        $class = CatechesisClass::query()->find($this->integer('catechesis_class_id'));
        $catechumen = Catechumen::query()->find($this->integer('catechumen_id'));

        if ($class === null || $catechumen === null) {
            return true;
        }

        return ($this->user()?->can('view', $class) ?? false)
            && ($this->user()?->can('view', $catechumen) || $this->user()?->isCurePrincipal());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catechumen_id' => ['required', 'integer', 'exists:catechumens,id'],
            'catechesis_class_id' => ['required', 'integer', 'exists:catechesis_classes,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
