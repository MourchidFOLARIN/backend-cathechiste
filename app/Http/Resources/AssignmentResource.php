<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'user_id' => $this->user_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'catechesis_class_id' => $this->catechesis_class_id,
            'site_id' => $this->site_id,
            'is_active' => $this->is_active,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'year' => new CatechesisYearResource($this->whenLoaded('year')),
            'class' => new CatechesisClassResource($this->whenLoaded('catechesisClass')),
            'site' => new SiteResource($this->whenLoaded('site')),
        ];
    }
}
