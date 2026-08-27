<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'name' => $this->name,
            'room_type' => $this->room_type,
            'floor' => $this->floor,
            'appliances_count' => $this->whenCounted('appliances'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
