<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class TariffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'rate_per_kwh' => 0.15,
            'service_charge' => 5,
            'currency' => 'USD',
            'effective_from' => now()->subYear()->toDateString(),
        ];
    }
}
