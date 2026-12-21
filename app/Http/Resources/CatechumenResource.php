<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CatechumenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'last_name' => $this->last_name,
            'first_names' => $this->first_names,
            'birth_date' => $this->birth_date?->toDateString(),
            'birth_place' => $this->birth_place,
            'sex' => $this->sex?->value,
            'guardian_contact' => $this->guardian_contact,
            'email' => $this->email,
            'is_baptized' => $this->is_baptized,
            'baptism_date' => $this->baptism_date?->toDateString(),
            'baptism_parish' => $this->baptism_parish,
            'photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'archived_at' => $this->archived_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
        ];
    }
}
