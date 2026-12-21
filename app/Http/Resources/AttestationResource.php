<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttestationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'catechumen_id' => $this->catechumen_id,
            'enrollment_id' => $this->enrollment_id,
            'catechesis_year_id' => $this->catechesis_year_id,
            'generated_at' => $this->generated_at,
            'download_path' => '/api/attestations/'.$this->id.'/download',
            'snapshot' => $this->snapshot,
        ];
    }
}
