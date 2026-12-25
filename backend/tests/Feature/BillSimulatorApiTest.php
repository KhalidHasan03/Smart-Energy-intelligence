<?php

namespace Tests\Feature;

use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BillSimulatorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_simulate_bill_with_overrides(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');

        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id, 'currency' => 'BDT']);
        $category = ApplianceCategory::factory()->create(['name' => 'Cooling', 'slug' => 'cooling-sim']);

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

        $response = $this->actingAs($user, 'sanctum')->postJson(
            "/api/v1/properties/{$property->id}/bill-simulator",
            ['overrides' => [(string) $ac->id => 6]]
        );

        $response->assertOk()
            ->assertJsonPath('data.property_id', $property->id)
            ->assertJsonPath('data.baseline.daily_kwh', 15)
            ->assertJsonPath('data.simulated.daily_kwh', 9)
            ->assertJsonStructure([
                'data' => [
                    'period',
                    'tariff',
                    'baseline' => ['projected_month_cost', 'projected_month_kwh'],
                    'simulated' => ['projected_month_cost', 'projected_month_kwh'],
                    'delta' => ['kwh', 'cost', 'percent'],
                    'warnings',
                    'appliance_impacts',
                ],
            ]);

        $this->assertLessThan(0, $response->json('data.delta.cost'));

        Carbon::setTestNow();
    }

    public function test_non_owner_cannot_simulate_property_bill(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/properties/{$property->id}/bill-simulator", ['overrides' => []])
            ->assertForbidden();
    }

    public function test_simulator_rejects_foreign_appliance_and_invalid_hours(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id]);
        $foreignProperty = Property::factory()->create();
        $category = ApplianceCategory::factory()->create();
        $foreignAppliance = Appliance::factory()->create([
            'property_id' => $foreignProperty->id,
            'appliance_category_id' => $category->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/properties/{$property->id}/bill-simulator", [
                'overrides' => [(string) $foreignAppliance->id => 5],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['overrides']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/properties/{$property->id}/bill-simulator", [
                'overrides' => ['abc' => 30],
            ])
            ->assertUnprocessable();
    }
}
