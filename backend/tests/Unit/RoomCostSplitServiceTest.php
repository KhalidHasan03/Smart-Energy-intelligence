<?php

namespace Tests\Unit;

use App\Domain\Billing\RoomCostSplitService;
use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RoomCostSplitServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_by_usage_reconciles_to_total_and_handles_unassigned(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');

        $property = Property::factory()->create(['currency' => 'BDT', 'occupants' => 6]);
        $roomA = Room::factory()->create(['property_id' => $property->id, 'name' => 'Room A']);
        $roomB = Room::factory()->create(['property_id' => $property->id, 'name' => 'Room B']);
        $category = ApplianceCategory::factory()->create(['slug' => 'split-cat']);

        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => $roomA->id, 'appliance_category_id' => $category->id, 'wattage' => 1000, 'quantity' => 1, 'avg_hours_per_day' => 10, 'is_active' => true]);
        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => $roomB->id, 'appliance_category_id' => $category->id, 'wattage' => 500, 'quantity' => 1, 'avg_hours_per_day' => 10, 'is_active' => true]);
        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => null, 'appliance_category_id' => $category->id, 'wattage' => 500, 'quantity' => 1, 'avg_hours_per_day' => 10, 'is_active' => true]);

        Tariff::factory()->create(['property_id' => $property->id, 'rate_per_kwh' => 10, 'service_charge' => 100, 'currency' => 'BDT', 'effective_from' => '2026-01-01']);
        DailyConsumption::factory()->create(['property_id' => $property->id, 'date' => '2026-06-05', 'total_kwh' => 100, 'total_cost' => 1000, 'source' => 'appliance_estimate']);

        $result = app(RoomCostSplitService::class)->split($property, ['mode' => 'by_usage', 'period' => 'current_month']);

        $this->assertSame('BDT', $result['currency']);
        $this->assertTrue($result['reconciliation']['balanced']);
        $this->assertSame($result['totals']['cost'], $result['reconciliation']['rooms_cost_sum']);
        $this->assertCount(3, $result['rooms']);
        $this->assertTrue(collect($result['rooms'])->contains(fn ($r) => $r['room_name'] === 'Unassigned'));
        $roomAShare = collect($result['rooms'])->firstWhere('room_name', 'Room A');
        $roomBShare = collect($result['rooms'])->firstWhere('room_name', 'Room B');
        $this->assertGreaterThan($roomBShare['cost'], $roomAShare['cost']);

        Carbon::setTestNow();
    }

    public function test_equal_people_mode_uses_overall_people_count(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');

        $property = Property::factory()->create(['currency' => 'BDT', 'occupants' => 4]);
        $room = Room::factory()->create(['property_id' => $property->id, 'name' => 'Room 1']);
        $category = ApplianceCategory::factory()->create(['slug' => 'split-cat-2']);
        Appliance::factory()->create(['property_id' => $property->id, 'room_id' => $room->id, 'appliance_category_id' => $category->id, 'wattage' => 1000, 'quantity' => 1, 'avg_hours_per_day' => 5, 'is_active' => true]);
        Tariff::factory()->create(['property_id' => $property->id, 'rate_per_kwh' => 10, 'service_charge' => 50, 'currency' => 'BDT', 'effective_from' => '2026-01-01']);
        DailyConsumption::factory()->create(['property_id' => $property->id, 'date' => '2026-06-05', 'total_kwh' => 10, 'total_cost' => 100, 'source' => 'appliance_estimate']);

        $result = app(RoomCostSplitService::class)->split($property, ['mode' => 'equal_people', 'people_count' => 5, 'period' => 'current_month']);

        $this->assertSame(5, $result['totals']['people_count']);
        $this->assertSame(30.0, $result['totals']['cost_per_person']); // (100 + 50) / 5
        $this->assertTrue($result['reconciliation']['balanced']);

        Carbon::setTestNow();
    }
}
