<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliberationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $enrollment = $this->enrollment;

        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'catechesis_class_id' => $this->catechesis_class_id,
            'weighted_average' => $enrollment?->result?->weighted_average,
            'attendance_rate' => $enrollment?->result?->attendance_rate,
            'decision_automatique' => $this->decision_automatique?->value,
            'decision_comite' => $this->decision_comite?->value,
            'committee_reason' => $this->committee_reason,
            'committee_meeting_on' => $this->committee_meeting_on?->toDateString(),
            'decision_cure' => $this->decision_cure?->value,
            'cure_reason' => $this->cure_reason,
            'decision_finale' => $this->decision_finale?->value,
            'finalized_at' => $this->finalized_at,
            'catechumen' => $enrollment?->catechumen ? [
                'id' => $enrollment->catechumen->id,
                'last_name' => $enrollment->catechumen->last_name,
                'first_names' => $enrollment->catechumen->first_names,
            ] : null,
            'class' => $enrollment?->catechesisClass ? [
                'id' => $enrollment->catechesisClass->id,
                'name' => $enrollment->snapshot_class_name ?: $enrollment->catechesisClass->name,
                'site_id' => $enrollment->catechesisClass->site_id,
                'level_id' => $enrollment->catechesisClass->level_id,
            ] : null,
        ];
    }
}
