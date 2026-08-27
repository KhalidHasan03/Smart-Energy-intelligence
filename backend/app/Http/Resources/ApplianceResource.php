<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplianceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'room_id' => $this->room_id,
            'room' => new RoomResource($this->whenLoaded('room')),
            'category' => new ApplianceCategoryResource($this->whenLoaded('category')),
            'name' => $this->name,
            'brand' => $this->brand,
            'model' => $this->model,
            'wattage' => (float) $this->wattage,
            'quantity' => $this->quantity,
            'avg_hours_per_day' => (float) $this->avg_hours_per_day,
            'purchase_year' => $this->purchase_year,
            'star_rating' => $this->star_rating,
            'is_active' => $this->is_active,
            'daily_kwh' => round($this->dailyKwh(), 3),
            'monthly_kwh' => round($this->dailyKwh() * 30, 2),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
