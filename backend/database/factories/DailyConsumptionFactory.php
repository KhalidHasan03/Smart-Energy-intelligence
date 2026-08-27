<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class DailyConsumptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'date' => $this->faker->dateTimeThisYear()->format('Y-m-d'),
            'total_kwh' => $this->faker->randomFloat(3, 1, 30),
            'total_cost' => $this->faker->randomFloat(2, 0.5, 10),
            'source' => 'appliance_estimate',
        ];
    }
}
