<?php

namespace Tests\Unit;

use App\Domain\Billing\BillingService;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Tariff;
use App\Support\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billing;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->billing = new BillingService;
        $this->property = Property::factory()->create(['currency' => 'USD']);
        Setting::flush();
    }

    public function test_resolves_property_tariff(): void
    {
        Tariff::factory()->create([
            'property_id' => $this->property->id,
            'rate_per_kwh' => 0.25,
            'effective_from' => '2026-01-01',
        ]);

        $snapshot = $this->billing->resolveTariff($this->property, '2026-06-15');

        $this->assertSame(0.25, $snapshot->ratePerKwh);
        $this->assertFalse($snapshot->isDefault);
    }

    public function test_uses_latest_tariff_effective_on_date(): void
    {
        Tariff::factory()->create([
            'property_id' => $this->property->id,
            'rate_per_kwh' => 0.10,
            'effective_from' => '2026-01-01',
        ]);
        Tariff::factory()->create([
            'property_id' => $this->property->id,
            'rate_per_kwh' => 0.20,
            'service_charge' => 10,
            'effective_from' => '2026-03-01',
        ]);

        $before = $this->billing->resolveTariff($this->property, '2026-02-15');
        $after = $this->billing->resolveTariff($this->property, '2026-04-15');

        $this->assertSame(0.10, $before->ratePerKwh);
        $this->assertSame(0.20, $after->ratePerKwh);
        $this->assertSame(10.0, $after->serviceCharge);
    }

    public function test_falls_back_to_platform_default_when_no_tariff(): void
    {
        Setting::set('default_tariff_rate', 0.42);

        $snapshot = $this->billing->resolveTariff($this->property);

        $this->assertSame(0.42, $snapshot->ratePerKwh);
        $this->assertTrue($snapshot->isDefault);
    }

    public function test_builds_bill_from_daily_consumptions(): void
    {
        DailyConsumption::factory()->count(2)->sequence(
            ['property_id' => $this->property->id, 'date' => '2026-05-01', 'total_kwh' => 10, 'total_cost' => 1.5],
            ['property_id' => $this->property->id, 'date' => '2026-05-02', 'total_kwh' => 5, 'total_cost' => 0.75],
        )->create();

        $bill = $this->billing->buildBill($this->property, '2026-05-01', '2026-05-31');

        $this->assertSame(15.0, $bill['kwh']);
        $this->assertSame(2.25, $bill['energy_cost']);
        $this->assertFalse($bill['is_projected']);
    }

    public function test_projects_end_of_month_bill(): void
    {
        DailyConsumption::factory()->create([
            'property_id' => $this->property->id,
            'date' => now()->toDateString(),
            'total_kwh' => 10,
            'total_cost' => 1.5,
        ]);

        Tariff::factory()->create([
            'property_id' => $this->property->id,
            'rate_per_kwh' => 0.15,
            'service_charge' => 5,
            'effective_from' => '2020-01-01',
        ]);

        $projected = $this->billing->projectCurrentMonthBill($this->property);

        $this->assertTrue($projected['is_projected']);
        // Projection must be at least the actual-to-date.
        $this->assertGreaterThanOrEqual(10, $projected['kwh']);
        // Service charge is always included in totals.
        $this->assertGreaterThanOrEqual(5, $projected['total']);
    }
}
