<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Recommendation;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_apply_recommendation_and_see_impact(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id, 'currency' => 'BDT']);
        Tariff::factory()->create(['property_id' => $property->id, 'rate_per_kwh' => 10, 'currency' => 'BDT', 'effective_from' => '2026-01-01']);
        $rec = Recommendation::create([
            'property_id' => $property->id,
            'rule_key' => 'test_rule',
            'title' => 'Test recommendation',
            'body' => 'Test body',
            'status' => 'new',
            'estimated_monthly_savings_kwh' => 50,
            'generated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/recommendations/{$rec->id}/apply");

        $response->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.applied_savings_kwh', 50)
            ->assertJsonPath('data.applied_savings_money', 500)
            ->assertJsonPath('data.currency', 'BDT')
            ->assertJsonPath('data.co2_kg_saved', 31)
            ->assertJsonStructure(['data' => ['applied_at', 'resolved_at']]);

        $impact = $this->actingAs($user, 'sanctum')->getJson("/api/v1/properties/{$property->id}/recommendations/impact");
        $impact->assertOk()
            ->assertJsonPath('data.counts.applied', 1)
            ->assertJsonPath('data.realized.kwh', 50)
            ->assertJsonPath('data.realized.money', 500)
            ->assertJsonPath('data.realized.co2_kg', 31);
    }

    public function test_marking_completed_via_update_stores_snapshot_and_summary(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id, 'currency' => 'BDT']);
        Tariff::factory()->create(['property_id' => $property->id, 'rate_per_kwh' => 10, 'currency' => 'BDT', 'effective_from' => '2026-01-01']);
        $rec = Recommendation::create([
            'property_id' => $property->id,
            'rule_key' => 'test_rule',
            'title' => 'Test recommendation',
            'body' => 'Test body',
            'status' => 'new',
            'estimated_monthly_savings_kwh' => 20,
            'generated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/v1/recommendations/{$rec->id}", ['status' => 'completed']);

        $response->assertOk()
            ->assertJsonPath('data.applied_savings_kwh', 20)
            ->assertJsonPath('data.applied_savings_money', 200)
            ->assertJsonPath('data.co2_kg_saved', 12.4)
            ->assertJsonPath('data.currency', 'BDT');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/properties/{$property->id}/recommendations/summary")
            ->assertOk()
            ->assertJsonPath('data.applied_count', 1)
            ->assertJsonPath('data.active_count', 0)
            ->assertJsonPath('data.estimated_monthly_savings_kwh', 20)
            ->assertJsonPath('data.estimated_monthly_savings_money', 200);
    }

    public function test_non_owner_cannot_apply_recommendation_or_view_impact(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create();
        $rec = Recommendation::create([
            'property_id' => $property->id,
            'rule_key' => 'test_rule',
            'title' => 'Test recommendation',
            'body' => 'Test body',
            'status' => 'new',
            'generated_at' => now(),
        ]);

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/recommendations/{$rec->id}/apply")->assertForbidden();
        $this->actingAs($user, 'sanctum')->getJson("/api/v1/properties/{$property->id}/recommendations/impact")->assertForbidden();
    }
}
