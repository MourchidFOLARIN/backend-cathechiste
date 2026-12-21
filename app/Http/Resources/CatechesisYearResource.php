<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatechesisYearResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'status' => $this->status?->value,
            'settings_frozen_at' => $this->settings_frozen_at,
            'opened_at' => $this->opened_at,
            'opened_by' => $this->opened_by,
            'level_settings' => YearLevelSettingResource::collection($this->whenLoaded('levelSettings')),
        ];
    }
}
