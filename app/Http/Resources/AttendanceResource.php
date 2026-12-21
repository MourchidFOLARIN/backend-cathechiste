<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'catechesis_session_id' => $this->catechesis_session_id,
            'mass_id' => $this->mass_id,
            'status' => $this->status?->value,
            'justification_reason' => $this->justification_reason,
            'recorded_by' => $this->recorded_by,
            'client_uuid' => $this->client_uuid,
            'client_updated_at' => $this->client_updated_at,
            'enrollment' => new EnrollmentResource($this->whenLoaded('enrollment')),
            'session' => new CatechesisSessionResource($this->whenLoaded('catechesisSession')),
            'mass' => new MassResource($this->whenLoaded('mass')),
        ];
    }
}
