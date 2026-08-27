<?php

namespace Database\Factories;

use App\Models\ApplianceCategory;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplianceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'appliance_category_id' => ApplianceCategory::factory(),
            'name' => $this->faker->randomElement(['Refrigerator', 'Air Conditioner', 'LED TV', 'Washing Machine', 'Ceiling Fan']),
            'wattage' => $this->faker->randomFloat(2, 20, 2000),
            'quantity' => 1,
            'avg_hours_per_day' => $this->faker->randomFloat(2, 1, 12),
            'is_active' => true,
        ];
    }
}
