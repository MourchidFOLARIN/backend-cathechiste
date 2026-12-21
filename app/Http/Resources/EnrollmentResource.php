<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'catechumen_id' => $this->catechumen_id,
            'catechesis_class_id' => $this->catechesis_class_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'status' => $this->status?->value,
            'frozen_min_average' => $this->frozen_min_average,
            'frozen_min_attendance_rate' => $this->frozen_min_attendance_rate,
            'frozen_session_weight' => $this->frozen_session_weight,
            'frozen_mass_weight' => $this->frozen_mass_weight,
            'frozen_default_coefficient' => $this->frozen_default_coefficient,
            'enrolled_at' => $this->enrolled_at,
            'ended_at' => $this->ended_at,
            'transferred_from_enrollment_id' => $this->transferred_from_enrollment_id,
            'transfer_reason' => $this->transfer_reason,
            'catechumen' => new CatechumenResource($this->whenLoaded('catechumen')),
            'class' => new CatechesisClassResource($this->whenLoaded('catechesisClass')),
            'year' => new CatechesisYearResource($this->whenLoaded('year')),
        ];
    }
}
