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
            'frozen_excused_absence_rule' => $this->frozen_excused_absence_rule?->value,
            'frozen_evaluation_absence_rule' => $this->frozen_evaluation_absence_rule?->value,
            'snapshot_class_name' => $this->snapshot_class_name,
            'snapshot_site_name' => $this->snapshot_site_name,
            'snapshot_level_name' => $this->snapshot_level_name,
            'snapshot_level_number' => $this->snapshot_level_number,
            'snapshot_catechist_name' => $this->snapshot_catechist_name,
            'snapshot_year_name' => $this->snapshot_year_name,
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
