<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'name' => 'Room '.$this->faker->unique()->numberBetween(1, 100),
            'room_type' => $this->faker->randomElement(['bedroom', 'office', 'kitchen', 'living_room']),
            'floor' => 0,
        ];
    }
}
