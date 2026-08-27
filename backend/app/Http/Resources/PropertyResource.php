<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'currency' => $this->currency,
            'occupants' => $this->occupants,
            'area_sqft' => $this->area_sqft !== null ? (float) $this->area_sqft : null,
            'has_rooms' => $this->has_rooms,
            'is_active' => $this->is_active,
            'rooms_count' => $this->whenCounted('rooms'),
            'appliances_count' => $this->whenCounted('appliances'),
            'current_tariff' => new TariffResource($this->whenLoaded('tariffs', fn () => $this->tariffs->first())),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
