<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeterReadingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reading_date' => $this->reading_date->toDateString(),
            'reading_value' => (float) $this->reading_value,
            'previous_value' => $this->previous_value !== null ? (float) $this->previous_value : null,
            'consumed_kwh' => $this->consumed_kwh !== null ? (float) $this->consumed_kwh : null,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
