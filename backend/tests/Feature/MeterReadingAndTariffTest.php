<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingAndTariffTest extends TestCase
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

    public function test_tariff_history_is_versioned_by_effective_date(): void
    {
        $post = fn (string $date, float $rate) => $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/tariffs", [
                'rate_per_kwh' => $rate,
                'effective_from' => $date,
            ]);

        $post(now()->subDays(30)->toDateString(), 0.10)->assertCreated();
        $post(now()->toDateString(), 0.20)->assertCreated();

        // Duplicate effective date must be rejected.
        $post(now()->toDateString(), 0.25)->assertUnprocessable();

        $list = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/properties/{$this->property->id}/tariffs");

        $list->assertOk()->assertJsonCount(2, 'data');
        // Ordered newest first.
        $this->assertSame('0.2', (string) $list->json('data.0.rate_per_kwh'));
    }

    public function test_meter_reading_computes_consumed_kwh(): void
    {
        $first = $this->actingAs($this->user, 'sanctum')->postJson(
            "/api/v1/properties/{$this->property->id}/readings",
            ['reading_date' => now()->subDays(7)->toDateString(), 'reading_value' => 1000],
        )->assertCreated()->json('data');

        $this->assertNull($first['consumed_kwh']);

        $second = $this->actingAs($this->user, 'sanctum')->postJson(
            "/api/v1/properties/{$this->property->id}/readings",
            ['reading_date' => now()->toDateString(), 'reading_value' => 1120],
        )->assertCreated()->json('data');

        $this->assertEqualsWithDelta(120, $second['consumed_kwh'], 0.01);
        $this->assertEqualsWithDelta(1000, $second['previous_value'], 0.001);

        // Consumption rows for the interval are marked as meter-derived.
        $meteredCount = \App\Models\DailyConsumption::where('property_id', $this->property->id)
            ->where('source', 'meter_reading')
            ->count();

        $this->assertSame(7, $meteredCount);
    }

    public function test_reading_cannot_be_lower_than_last_reading(): void
    {
        MeterReading::factory()->create([
            'property_id' => $this->property->id,
            'reading_date' => now()->subDay(),
            'reading_value' => 5000,
        ]);

        $this->actingAs($this->user, 'sanctum')->postJson(
            "/api/v1/properties/{$this->property->id}/readings",
            ['reading_date' => now()->toDateString(), 'reading_value' => 4000],
        )->assertUnprocessable();
    }
}
