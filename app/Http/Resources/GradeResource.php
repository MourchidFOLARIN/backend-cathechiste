<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluation_id' => $this->evaluation_id,
            'enrollment_id' => $this->enrollment_id,
            'score' => $this->score,
            'status' => $this->status?->value,
            'recorded_by' => $this->recorded_by,
            'client_uuid' => $this->client_uuid,
            'client_updated_at' => $this->client_updated_at,
            'evaluation' => new EvaluationResource($this->whenLoaded('evaluation')),
            'enrollment' => new EnrollmentResource($this->whenLoaded('enrollment')),
        ];
    }
}
