<?php

namespace Tests\Feature;

use App\Models\Appliance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_dashboard_without_properties_returns_empty_state(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('has_properties', false);
    }

    public function test_dashboard_aggregates_totals_trend_and_breakdown(): void
    {
        $property = \App\Models\Property::factory()->home()->create([
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        Appliance::factory()->create([
            'property_id' => $property->id,
            'wattage' => 1000,
            'quantity' => 1,
            'avg_hours_per_day' => 5, // 5 kWh/day
        ]);

        app(\App\Domain\Consumption\ConsumptionService::class)->recomputeFromToday($property);

        $dashboard = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/dashboard');

        $dashboard->assertOk()
            ->assertJsonPath('has_properties', true)
            ->assertJsonPath('totals.current_month_kwh', function ($value) {
                return $value >= 0;
            })
            ->assertJsonStructure([
                'properties',
                'totals' => ['today_kwh', 'current_month_cost', 'projected_month_cost'],
                'trend_30d' => [['date', 'kwh']],
                'appliance_breakdown',
                'recent_alerts',
                'unread_alerts',
            ]);

        // Today's estimate from appliance data must be 5 kWh.
        $this->assertEqualsWithDelta(5.0, $dashboard->json('totals.today_kwh'), 0.001);

        // Breakdown should include the appliance's category with ~5 kWh daily.
        $breakdown = collect($dashboard->json('appliance_breakdown'));
        $this->assertTrue($breakdown->contains('daily_kwh', 5.0));
    }
}
