<?php

namespace Tests\Unit;

use App\Domain\Billing\BillSimulatorService;
use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BillSimulatorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_simulation_reduces_projected_cost_when_hours_drop(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');

        $property = Property::factory()->create(['currency' => 'BDT']);
        $category = ApplianceCategory::factory()->create(['name' => 'Cooling', 'slug' => 'cooling']);

        $ac = Appliance::factory()->create([
            'property_id' => $property->id,
            'appliance_category_id' => $category->id,
            'name' => 'AC',
            'wattage' => 1500,
            'quantity' => 1,
            'avg_hours_per_day' => 10,
            'is_active' => true,
        ]);

        Tariff::factory()->create([
            'property_id' => $property->id,
            'rate_per_kwh' => 8,
            'service_charge' => 100,
            'currency' => 'BDT',
            'effective_from' => '2026-01-01',
        ]);

        DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => '2026-06-09',
            'total_kwh' => 15,
            'total_cost' => 120,
            'source' => 'appliance_estimate',
        ]);

        $service = app(BillSimulatorService::class);

        $baseline = $service->simulate($property);
        $simulated = $service->simulate($property, [$ac->id => 6]);

        $this->assertSame(15.0, $baseline['baseline']['daily_kwh']);
        $this->assertSame(9.0, $simulated['simulated']['daily_kwh']);
        $this->assertLessThan($baseline['baseline']['projected_month_cost'], $simulated['simulated']['projected_month_cost']);
        $this->assertLessThan(0, $simulated['delta']['cost']);
        $this->assertCount(1, $simulated['appliance_impacts']);
        $this->assertSame(6.0, $simulated['appliance_impacts'][0]['simulated_hours_per_day']);

        Carbon::setTestNow();
    }

    public function test_simulation_clamps_hours_and_warns_on_threshold_crossing(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');

        $property = Property::factory()->create(['currency' => 'BDT']);
        $category = ApplianceCategory::factory()->create(['name' => 'Cooling', 'slug' => 'cooling-2']);

        $ac = Appliance::factory()->create([
            'property_id' => $property->id,
            'appliance_category_id' => $category->id,
            'name' => 'Old AC',
            'wattage' => 2000,
            'quantity' => 1,
            'avg_hours_per_day' => 6,
            'is_active' => true,
        ]);

        Tariff::factory()->create([
            'property_id' => $property->id,
            'rate_per_kwh' => 8,
            'service_charge' => 100,
            'currency' => 'BDT',
            'effective_from' => '2026-01-01',
        ]);

        DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => '2026-05-15',
            'total_kwh' => 10,
            'total_cost' => 80,
            'source' => 'appliance_estimate',
        ]);

        $service = app(BillSimulatorService::class);
        $result = $service->simulate($property, [$ac->id => 30]);

        $this->assertSame(24.0, $result['appliance_impacts'][0]['simulated_hours_per_day']);
        $this->assertNotEmpty($result['warnings']);
        $this->assertSame('threshold_crossing', $result['warnings'][0]['type']);

        Carbon::setTestNow();
    }
}
