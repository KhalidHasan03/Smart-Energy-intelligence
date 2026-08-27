<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'property_name' => $this->whenLoaded('property', fn () => $this->property?->name),
            'type' => $this->type,
            'severity' => $this->severity,
            'title' => $this->title,
            'message' => $this->message,
            'payload' => $this->payload,
            'triggered_at' => $this->triggered_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
            'is_read' => $this->read_at !== null,
        ];
    }
}
