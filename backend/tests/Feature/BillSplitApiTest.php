<?php

namespace Tests\Feature;

use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillSplitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_get_bill_split_and_export_csv(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id, 'currency' => 'BDT', 'occupants' => 4]);
        $roomA = Room::factory()->create(['property_id' => $property->id, 'name' => 'Room A']);
        $roomB = Room::factory()->create(['property_id' => $property->id, 'name' => 'Room B']);
        $category = ApplianceCategory::factory()->create(['slug' => 'split-api']);

        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => $roomA->id, 'appliance_category_id' => $category->id, 'wattage' => 1000, 'quantity' => 1, 'avg_hours_per_day' => 8, 'is_active' => true]);
        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => $roomB->id, 'appliance_category_id' => $category->id, 'wattage' => 500, 'quantity' => 1, 'avg_hours_per_day' => 8, 'is_active' => true]);
        Tariff::factory()->create(['property_id' => $property->id, 'rate_per_kwh' => 10, 'service_charge' => 100, 'currency' => 'BDT', 'effective_from' => '2026-01-01']);
        DailyConsumption::factory()->create(['property_id' => $property->id, 'date' => now()->toDateString(), 'total_kwh' => 20, 'total_cost' => 200, 'source' => 'appliance_estimate']);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/properties/{$property->id}/bill-split", [
            'period' => 'current_month',
            'mode' => 'by_usage',
            'people_count' => 4,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.property_id', $property->id)
            ->assertJsonPath('data.mode', 'by_usage')
            ->assertJsonStructure([
                'data' => [
                    'period', 'mode', 'currency', 'totals' => ['kwh', 'cost', 'cost_per_person'], 'rooms', 'reconciliation' => ['balanced']
                ],
            ]);

        $this->assertTrue($response->json('data.reconciliation.balanced'));
        $this->assertCount(2, $response->json('data.rooms'));

        $export = $this->actingAs($user, 'sanctum')->get("/api/v1/properties/{$property->id}/bill-split/export?period=current_month&mode=by_usage&people_count=4");
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('content-type'));
        $this->assertStringContainsString('Room,Appliances', $export->streamedContent());
    }

    public function test_non_owner_cannot_get_bill_split(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/properties/{$property->id}/bill-split", [])
            ->assertForbidden();
    }

    public function test_bill_split_rejects_invalid_room_person_mapping(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->create(['user_id' => $user->id]);
        $otherRoom = Room::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/properties/{$property->id}/bill-split", [
                'room_people' => [$otherRoom->id => 2],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['room_people']);
    }
}
