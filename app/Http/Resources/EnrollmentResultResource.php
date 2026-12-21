<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'weighted_average' => $this->weighted_average,
            'attendance_rate' => $this->attendance_rate,
            'session_rate' => $this->session_rate,
            'mass_rate' => $this->mass_rate,
            'decision_automatique' => $this->decision_automatique?->value,
            'is_official' => $this->is_official,
            'calculated_at' => $this->calculated_at,
            'detail' => $this->detail,
            'enrollment' => new EnrollmentResource($this->whenLoaded('enrollment')),
            'deliberation' => new DeliberationResource($this->whenLoaded('enrollment.deliberation')),
        ];
    }
}
