<?php

namespace Tests\Unit;

use App\Domain\Alerts\Rules\HighConsumptionRule;
use App\Domain\Alerts\Rules\UnusualUsageRule;
use App\Domain\Recommendations\RecommendationEngine;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Support\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertRulesTest extends TestCase
{
    use RefreshDatabase;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flush();
        $this->property = Property::factory()->create();
    }

    public function test_high_consumption_triggers_above_threshold(): void
    {
        // 7-day trailing average of 10 kWh; today spikes to 15 kWh (+50% > default 20% threshold).
        foreach (range(1, 7) as $i) {
            DailyConsumption::factory()->create([
                'property_id' => $this->property->id,
                'date' => today()->subDays($i)->toDateString(),
                'total_kwh' => 10,
            ]);
        }

        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => today()->toDateString(),
            'total_kwh' => 15,
        ]);

        $draft = (new HighConsumptionRule(app(\App\Repositories\DailyConsumptionRepository::class)))
            ->evaluate($this->property->fresh());

        $this->assertNotNull($draft);
        $this->assertSame('high_consumption', $draft->type);
        $this->assertEqualsWithDelta(50, $draft->payload['excess_percent'], 0.5);
    }

    public function test_high_consumption_not_triggered_within_threshold(): void
    {
        foreach (range(1, 7) as $i) {
            DailyConsumption::factory()->create([
                'property_id' => $this->property->id,
                'date' => today()->subDays($i)->toDateString(),
                'total_kwh' => 10,
            ]);
        }

        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => today()->toDateString(),
            'total_kwh' => 11,
        ]);

        $draft = (new HighConsumptionRule(app(\App\Repositories\DailyConsumptionRepository::class)))
            ->evaluate($this->property->fresh());

        $this->assertNull($draft);
    }

    public function test_unusual_usage_triggers_on_day_over_day_spike(): void
    {
        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => today()->subDay()->toDateString(),
            'total_kwh' => 4,
        ]);
        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => today()->toDateString(),
            'total_kwh' => 8,
        ]);

        $draft = (new UnusualUsageRule(app(\App\Repositories\DailyConsumptionRepository::class)))
            ->evaluate($this->property->fresh());

        $this->assertNotNull($draft);
        $this->assertSame('unusual_usage', $draft->type);
        $this->assertEqualsWithDelta(100, $draft->payload['change_percent'], 0.5);
    }

    public function test_alert_engine_deduplicates_within_window(): void
    {
        foreach (range(1, 8) as $i) {
            DailyConsumption::factory()->create([
                'property_id' => $this->property->id,
                'date' => today()->subDays($i)->toDateString(),
                'total_kwh' => 10,
            ]);
        }
        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => today()->toDateString(),
            'total_kwh' => 16,
        ]);

        $engine = app(\App\Domain\Alerts\AlertEngine::class);

        $first = $engine->evaluate($this->property->fresh());
        $second = $engine->evaluate($this->property->fresh());

        $this->assertNotSame([], $first);
        $this->assertSame([], $second, 'Duplicate alerts must be suppressed within dedup window.');
    }

    public function test_recommendation_engine_generates_and_deduplicates(): void
    {
        Setting::flush();

        $cooling = ApplianceCategory::factory()->create(['slug' => 'cooling', 'name' => 'Cooling']);

        $appliance = $this->property->appliances()->create([
            'appliance_category_id' => $cooling->id,
            'name' => 'Old AC',
            'wattage' => 1800,
            'quantity' => 1,
            'avg_hours_per_day' => 8,
        ]);

        $engine = new RecommendationEngine;

        $first = $engine->generate($this->property->fresh());
        $keys = array_column(array_map(fn ($r) => ['k' => $r->rule_key, 'a' => $r->appliance_id], $first), 'k');
        $firstRun = collect($first);

        // The inefficient cooling rule must fire for this appliance.
        $this->assertTrue($firstRun->contains('rule_key', 'inefficient_cooling'));
        $this->assertTrue($firstRun->contains('appliance_id', $appliance->id));

        // Second run immediately after: nothing new.
        $second = $engine->generate($this->property->fresh());
        $this->assertSame([], $second);

        $this->assertNotEmpty($keys);
    }
}
