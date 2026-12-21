<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class YearLevelSettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level_id' => $this->level_id,
            'level' => new LevelResource($this->whenLoaded('level')),
            'min_average' => $this->min_average,
            'min_attendance_rate' => $this->min_attendance_rate,
            'session_weight' => $this->session_weight,
            'mass_weight' => $this->mass_weight,
            'default_coefficient' => $this->default_coefficient,
        ];
    }
}
