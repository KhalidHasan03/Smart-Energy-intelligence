<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PropertyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->randomElement(['Home', 'City Office', 'Sunrise Hostel']).' '.$this->faker->numberBetween(1, 99),
            'type' => $this->faker->randomElement(['home', 'hostel', 'office']),
            'city' => $this->faker->city,
            'country' => $this->faker->country,
            'currency' => 'USD',
            'occupants' => $this->faker->numberBetween(1, 10),
            'has_rooms' => false,
            'is_active' => true,
        ];
    }

    public function home(): static
    {
        return $this->state(fn () => ['type' => 'home']);
    }

    public function hostel(): static
    {
        return $this->state(fn () => ['type' => 'hostel', 'has_rooms' => true]);
    }
}
