<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Sesuai Modul 4 Bab 3.1 & Bab 4.2 (Penggunaan whenLoaded untuk relasi)
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'rating' => (float) $this->rating,
            'release_year' => (int) $this->release_year,
            'description' => $this->description,
            'is_available' => (bool) $this->is_available,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'users' => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
