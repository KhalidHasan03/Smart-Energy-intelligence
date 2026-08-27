<?php

namespace Tests\Unit;

use App\Domain\Consumption\ConsumptionCalculator;
use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsumptionCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private ConsumptionCalculator $calculator;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ConsumptionCalculator;
        $this->property = Property::factory()->create();
    }

    public function test_computes_daily_kwh_from_wattage_quantity_and_hours(): void
    {
        $category = ApplianceCategory::factory()->create(['slug' => 'cooling']);

        // 1500W × 2 units × 8h = 24000Wh = 24 kWh
        $this->property->appliances()->create([
            'appliance_category_id' => $category->id,
            'name' => 'Air Conditioner',
            'wattage' => 1500,
            'quantity' => 2,
            'avg_hours_per_day' => 8,
        ]);

        $this->assertSame(24.0, $this->calculator->propertyDailyKwh($this->property));
    }

    public function test_sums_multiple_appliances(): void
    {
        $lighting = ApplianceCategory::factory()->create(['slug' => 'lighting']);
        $cooling = ApplianceCategory::factory()->create(['slug' => 'cooling']);

        // 10W × 4 × 5h = 0.2 kWh
        $this->property->appliances()->create([
            'appliance_category_id' => $lighting->id,
            'name' => 'LED Bulbs',
            'wattage' => 10,
            'quantity' => 4,
            'avg_hours_per_day' => 5,
        ]);

        // 2000W × 1 × 1.5h = 3 kWh
        $this->property->appliances()->create([
            'appliance_category_id' => $cooling->id,
            'name' => 'Heater',
            'wattage' => 2000,
            'quantity' => 1,
            'avg_hours_per_day' => 1.5,
        ]);

        $this->assertEqualsWithDelta(3.2, $this->calculator->propertyDailyKwh($this->property), 0.001);
    }

    public function test_inactive_appliances_are_excluded(): void
    {
        $category = ApplianceCategory::factory()->create();

        $this->property->appliances()->create([
            'appliance_category_id' => $category->id,
            'name' => 'Old Freezer',
            'wattage' => 5000,
            'quantity' => 1,
            'avg_hours_per_day' => 24,
            'is_active' => false,
        ]);

        $this->assertSame(0.0, $this->calculator->propertyDailyKwh($this->property));
    }

    public function test_category_breakdown_groups_by_category(): void
    {
        $lighting = ApplianceCategory::factory()->create(['slug' => 'lighting', 'name' => 'Lighting']);
        $cooling = ApplianceCategory::factory()->create(['slug' => 'cooling', 'name' => 'Cooling']);

        // Lighting: 60W × 1 × 5h = 0.3 kWh
        $this->property->appliances()->create([
            'appliance_category_id' => $lighting->id, 'name' => 'Bulb',
            'wattage' => 60, 'quantity' => 1, 'avg_hours_per_day' => 5,
        ]);
        // Cooling: 1000W × 1 × 4h = 4 kWh
        $this->property->appliances()->create([
            'appliance_category_id' => $cooling->id, 'name' => 'AC',
            'wattage' => 1000, 'quantity' => 1, 'avg_hours_per_day' => 4,
        ]);

        $breakdown = $this->calculator->categoryBreakdown($this->property);

        $this->assertCount(2, $breakdown);
        $this->assertSame('Cooling', $breakdown[0]['category']);
        $this->assertEqualsWithDelta(4.0, $breakdown[0]['daily_kwh'], 0.001);
        $this->assertEqualsWithDelta(0.3, $breakdown[1]['daily_kwh'], 0.001);
    }
}
