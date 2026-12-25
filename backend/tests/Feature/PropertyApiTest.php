<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_creates_property_with_initial_tariff(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/properties', [
            'name' => 'My Home',
            'type' => 'home',
            'currency' => 'usd',
            'occupants' => 4,
            'initial_tariff_rate' => 0.18,
        ]);

        $response->assertCreated()->assertJsonPath('data.name', 'My Home');

        $this->assertDatabaseHas('properties', ['user_id' => $this->user->id, 'currency' => 'USD']);
        $this->assertDatabaseHas('tariffs', ['rate_per_kwh' => 0.18]);
    }

    public function test_user_only_sees_own_properties(): void
    {
        Property::factory()->count(2)->create(['user_id' => $this->user->id]);
        Property::factory()->count(3)->create(); // other users

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/properties')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_user_cannot_access_another_users_property(): void
    {
        $foreign = Property::factory()->create();

        $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/properties/{$foreign->id}")
            ->assertForbidden();
    }

    public function test_user_cannot_update_another_users_property(): void
    {
        $foreign = Property::factory()->create(['name' => 'Other Home']);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/properties/{$foreign->id}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseHas('properties', ['id' => $foreign->id, 'name' => 'Other Home']);
    }

    public function test_user_can_update_own_property(): void
    {
        $property = Property::factory()->create(['user_id' => $this->user->id, 'name' => 'Old Name']);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/properties/{$property->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('properties', ['id' => $property->id, 'name' => 'New Name']);
    }

    public function test_property_validation_rejects_bad_type(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/properties', ['name' => 'X', 'type' => 'castle'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    public function test_summary_returns_tariff_and_bills(): void
    {
        $property = Property::factory()->home()->create([
            'user_id' => $this->user->id,
            'has_rooms' => false,
            'is_active' => true,
        ]);

        $summary = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/properties/{$property->id}/summary");

        $summary->assertOk()
            ->assertJsonStructure([
                'tariff' => ['rate_per_kwh'],
                'current_month' => ['kwh', 'total'],
                'projected_month' => ['is_projected'],
                'last_month' => [],
                'today_kwh',
            ]);
    }

    public function test_bills_returns_twelve_months_for_year(): void
    {
        $property = Property::factory()->create(['user_id' => $this->user->id]);

        \App\Models\DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => now()->startOfYear()->toDateString(),
            'total_kwh' => 100,
            'total_cost' => 15,
        ]);

        $bills = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/properties/'.$property->id.'/bills?year='.now()->year);

        $bills->assertOk()
            ->assertJsonCount(12, 'months')
            ->assertJsonPath('months.0.kwh', 100);
    }
}
