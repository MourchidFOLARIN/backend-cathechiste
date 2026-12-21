<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'title' => $this->title,
            'held_on' => $this->held_on?->toDateString(),
            'max_score' => $this->max_score,
            'coefficient' => $this->coefficient,
            'status' => $this->status?->value,
            'created_by' => $this->created_by,
            'year' => new CatechesisYearResource($this->whenLoaded('year')),
            'levels' => LevelResource::collection($this->whenLoaded('levels')),
            'classes' => CatechesisClassResource::collection($this->whenLoaded('classes')),
        ];
    }
}
