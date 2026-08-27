<?php

namespace Database\Factories;

use App\Models\MeterReading;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class MeterReadingFactory extends Factory
{
    protected $model = MeterReading::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'reading_date' => $this->faker->dateTimeThisYear()->format('Y-m-d'),
            'reading_value' => $this->faker->randomFloat(2, 100, 5000),
        ];
    }
}
