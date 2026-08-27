<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DailyConsumptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'date' => $this->date->toDateString(),
            'total_kwh' => (float) $this->total_kwh,
            'total_cost' => (float) $this->total_cost,
            'source' => $this->source,
        ];
    }
}
