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

    public function test_dashboard_exposes_additive_savings_trend_provenance_and_7day_comparison(): void
    {
        $property = \App\Models\Property::factory()->home()->create([
            'user_id' => $this->user->id,
            'is_active' => true,
            'currency' => 'BDT',
        ]);

        \App\Models\Tariff::factory()->create([
            'property_id' => $property->id,
            'rate_per_kwh' => 10,
            'currency' => 'BDT',
            'effective_from' => '2026-01-01',
        ]);

        \App\Models\DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => now()->toDateString(),
            'total_kwh' => 12,
            'total_cost' => 120,
            'source' => 'meter_reading',
        ]);
        \App\Models\DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => now()->subDay()->toDateString(),
            'total_kwh' => 6,
            'total_cost' => 60,
            'source' => 'appliance_estimate',
        ]);

        foreach ([['high', 20], ['medium', 10], ['low', 5], ['high', 30]] as [$priority, $kwh]) {
            \App\Models\Recommendation::create([
                'property_id' => $property->id,
                'rule_key' => 'dash_rule_'.uniqid(),
                'title' => 'Tip '.$kwh,
                'body' => 'Body',
                'priority' => $priority,
                'estimated_monthly_savings_kwh' => $kwh,
                'status' => 'new',
                'generated_at' => now(),
            ]);
        }

        $dashboard = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/dashboard');

        $dashboard->assertOk()
            ->assertJsonStructure([
                'trend_30d' => [['date', 'kwh']],
                'trend_30d_detailed' => [['date', 'kwh', 'source', 'metered_kwh', 'estimated_kwh']],
                'today_vs_7day_avg' => ['today', 'avg7', 'delta_percent'],
                'potential_savings' => ['kwh', 'money', 'currency'],
                'top_recommendations' => [['id', 'title', 'priority', 'estimated_monthly_savings_kwh']],
            ])
            ->assertJsonPath('today_vs_7day_avg.today', 12)
            ->assertJsonPath('today_vs_7day_avg.avg7', 0.857)
            ->assertJsonPath('potential_savings.kwh', 65)
            ->assertJsonPath('potential_savings.money', 650)
            ->assertJsonPath('potential_savings.currency', 'BDT');

        $this->assertCount(3, $dashboard->json('top_recommendations'));
        $this->assertEqualsCanonicalizing([30, 20, 10], array_column($dashboard->json('top_recommendations'), 'estimated_monthly_savings_kwh'));

        $todayPoint = collect($dashboard->json('trend_30d_detailed'))->firstWhere('date', now()->toDateString());
        $this->assertEquals('meter_reading', $todayPoint['source']);
        $this->assertEquals(12, $todayPoint['metered_kwh']);
        $this->assertEquals(0, $todayPoint['estimated_kwh']);
    }
}
