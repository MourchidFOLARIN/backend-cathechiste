<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatechesisClassResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'catechesis_year_id' => $this->catechesis_year_id,
            'site_id' => $this->site_id,
            'level_id' => $this->level_id,
            'year' => new CatechesisYearResource($this->whenLoaded('year')),
            'site' => new SiteResource($this->whenLoaded('site')),
            'level' => new LevelResource($this->whenLoaded('level')),
        ];
    }
}
