<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatechesisSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'catechesis_class_id' => $this->catechesis_class_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'held_on' => $this->held_on?->toDateString(),
            'theme' => $this->theme,
            'status' => $this->status?->value,
            'client_uuid' => $this->client_uuid,
            'client_updated_at' => $this->client_updated_at,
            'created_by' => $this->created_by,
            'class' => new CatechesisClassResource($this->whenLoaded('catechesisClass')),
            'year' => new CatechesisYearResource($this->whenLoaded('year')),
        ];
    }
}
