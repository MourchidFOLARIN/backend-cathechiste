<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SyncConflictResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'resource_type' => $this->resource_type,
            'resource_id' => $this->resource_id,
            'client_uuid' => $this->client_uuid,
            'winning_payload' => $this->winning_payload,
            'losing_payload' => $this->losing_payload,
            'winning_client_updated_at' => $this->winning_client_updated_at,
            'losing_client_updated_at' => $this->losing_client_updated_at,
            'resolution' => $this->resolution,
            'created_at' => $this->created_at,
        ];
    }
}
