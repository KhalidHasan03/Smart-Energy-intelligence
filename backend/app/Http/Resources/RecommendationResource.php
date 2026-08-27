<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecommendationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'appliance_id' => $this->appliance_id,
            'rule_key' => $this->rule_key,
            'title' => $this->title,
            'body' => $this->body,
            'category' => $this->category,
            'estimated_monthly_savings_kwh' => (float) $this->estimated_monthly_savings_kwh,
            'priority' => $this->priority,
            'status' => $this->status,
            'generated_at' => $this->generated_at?->toIso8601String(),
        ];
    }
}
