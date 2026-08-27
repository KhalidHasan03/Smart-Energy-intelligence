<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TariffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (! $this->resource) {
            return [];
        }

        return [
            'id' => $this->id,
            'rate_per_kwh' => (float) $this->rate_per_kwh,
            'service_charge' => (float) $this->service_charge,
            'currency' => $this->currency,
            'effective_from' => $this->effective_from->toDateString(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
