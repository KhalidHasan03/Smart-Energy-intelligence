<?php

namespace Tests\Feature;

use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplianceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->property = Property::factory()->create(['user_id' => $this->user->id]);
    }

    public function test_user_creates_appliance_and_daily_consumption_is_recomputed(): void
    {
        $category = ApplianceCategory::factory()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/appliances", [
                'appliance_category_id' => $category->id,
                'name' => 'Air Conditioner',
                'wattage' => 1500,
                'quantity' => 1,
                'avg_hours_per_day' => 8,
            ]);

        // 1500 × 8 / 1000 = 12 kWh/day
        $response->assertCreated()
            ->assertJsonPath('data.daily_kwh', 12)
            ->assertJsonPath('data.monthly_kwh', 360);

        $today = DailyConsumption::where('property_id', $this->property->id)
            ->whereDate('date', today())
            ->first();

        $this->assertNotNull($today, 'Daily consumption row must exist after appliance creation.');
        $this->assertEqualsWithDelta(12.0, (float) $today->total_kwh, 0.001);
        $this->assertSame('appliance_estimate', $today->source);
    }

    public function test_room_id_must_belong_to_same_property(): void
    {
        $category = ApplianceCategory::factory()->create();
        $foreignRoom = \App\Models\Room::factory()->create(); // belongs to another property

        $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/appliances", [
                'appliance_category_id' => $category->id,
                'name' => 'Fan',
                'wattage' => 75,
                'quantity' => 2,
                'avg_hours_per_day' => 6,
                'room_id' => $foreignRoom->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['room_id']);
    }

    public function test_updating_appliance_recomputes_today(): void
    {
        $appliance = Appliance::factory()->create([
            'property_id' => $this->property->id,
            'wattage' => 1000,
            'avg_hours_per_day' => 5,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/properties/{$this->property->id}/appliances/{$appliance->id}", [
                'wattage' => 2000,
            ])
            ->assertOk()
            ->assertJsonPath('data.daily_kwh', 10);

        $this->assertSame(
            10,
            (int) DailyConsumption::where('property_id', $this->property->id)->whereDate('date', today())->value('total_kwh'),
        );
    }

    public function test_toggle_disables_appliance(): void
    {
        $appliance = Appliance::factory()->create(['property_id' => $this->property->id]);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/properties/{$this->property->id}/appliances/{$appliance->id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_user_cannot_modify_another_users_appliance(): void
    {
        $foreignProperty = Property::factory()->create();
        $appliance = Appliance::factory()->create(['property_id' => $foreignProperty->id]);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/properties/{$foreignProperty->id}/appliances/{$appliance->id}/toggle")
            ->assertForbidden();
    }
}
