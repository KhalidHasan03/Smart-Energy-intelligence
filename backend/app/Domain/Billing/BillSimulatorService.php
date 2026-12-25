<?php

namespace App\Domain\Billing;

use App\Domain\Consumption\ConsumptionCalculator;
use App\Models\Property;
use Illuminate\Support\Carbon;

class BillSimulatorService
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly ConsumptionCalculator $calculator,
    ) {
    }

    /**
     * Simulate projected month-end bill with appliance hour overrides.
     *
     * @param array<int, float|int|string> $overrides appliance_id => avg_hours_per_day
     * @return array<string, mixed>
     */
    public function simulate(Property $property, array $overrides = [], ?Carbon $asOf = null): array
    {
        $asOf ??= now();
        $monthStart = $asOf->copy()->startOfMonth()->toDateString();
        $today = $asOf->copy()->toDateString();
        $daysInMonth = $asOf->daysInMonth;
        $daysElapsed = max(1, $asOf->day);
        $remainingDays = max(0, $daysInMonth - $daysElapsed);

        $tariff = $this->billing->resolveTariff($property, $today);
        $currentBill = $this->billing->buildBill($property, $monthStart, $today);
        $projected = $this->billing->projectCurrentMonthBill($property);

        $actualKwhToDate = (float) ($projected['actual_kwh_to_date'] ?? $currentBill['kwh']);
        $baselineDailyKwh = $this->calculator->propertyDailyKwh($property);
        $baselineProjectedKwh = round($actualKwhToDate + ($baselineDailyKwh * $remainingDays), 3);
        $baselineProjectedCost = round(
            $this->billing->costForKwh($baselineProjectedKwh, $tariff->ratePerKwh) + $tariff->serviceCharge,
            2,
        );

        $appliances = $property->appliances()->active()->with(['category:id,name,color', 'room:id,name'])->get();

        $simulatedDailyKwh = 0.0;
        $impacts = [];

        foreach ($appliances as $appliance) {
            $baselineApplianceDaily = $appliance->dailyKwh();
            $hours = array_key_exists($appliance->id, $overrides)
                ? max(0.0, min(24.0, (float) $overrides[$appliance->id]))
                : (float) $appliance->avg_hours_per_day;

            $simulatedApplianceDaily = ((float) $appliance->wattage * (int) $appliance->quantity * $hours) / 1000;
            $simulatedDailyKwh += $simulatedApplianceDaily;

            $dailyDeltaKwh = round($simulatedApplianceDaily - $baselineApplianceDaily, 3);
            $monthlyDeltaKwh = round($dailyDeltaKwh * $remainingDays, 3);
            $monthlyDeltaCost = round($monthlyDeltaKwh * $tariff->ratePerKwh, 2);

            $impacts[] = [
                'appliance_id' => $appliance->id,
                'name' => $appliance->name,
                'category' => $appliance->category?->name,
                'room' => $appliance->room?->name,
                'baseline_hours_per_day' => round((float) $appliance->avg_hours_per_day, 2),
                'simulated_hours_per_day' => round($hours, 2),
                'baseline_daily_kwh' => round($baselineApplianceDaily, 3),
                'simulated_daily_kwh' => round($simulatedApplianceDaily, 3),
                'monthly_delta_kwh' => $monthlyDeltaKwh,
                'monthly_delta_cost' => $monthlyDeltaCost,
            ];
        }

        usort($impacts, fn ($a, $b) => abs($b['monthly_delta_cost']) <=> abs($a['monthly_delta_cost']));

        $simulatedDailyKwh = round($simulatedDailyKwh, 3);
        $simulatedProjectedKwh = round($actualKwhToDate + ($simulatedDailyKwh * $remainingDays), 3);
        $simulatedProjectedCost = round(
            $this->billing->costForKwh($simulatedProjectedKwh, $tariff->ratePerKwh) + $tariff->serviceCharge,
            2,
        );

        $lastMonth = $asOf->copy()->subMonthNoOverflow();
        $lastMonthBill = $this->billing->buildBill(
            $property,
            $lastMonth->startOfMonth()->toDateString(),
            $lastMonth->endOfMonth()->toDateString(),
        );

        $thresholdKwh = (float) ($lastMonthBill['kwh'] ?? 0) > 0
            ? round((float) $lastMonthBill['kwh'] * 1.1, 3)
            : null;

        $warnings = [];
        if ($thresholdKwh !== null && $simulatedProjectedKwh > $thresholdKwh) {
            $warnings[] = [
                'type' => 'threshold_crossing',
                'severity' => 'warning',
                'message' => 'Simulated projection crosses your last-month usage threshold (+10%).',
                'threshold_kwh' => $thresholdKwh,
                'projected_kwh' => $simulatedProjectedKwh,
            ];
        }

        $deltaCost = round($simulatedProjectedCost - $baselineProjectedCost, 2);
        $deltaKwh = round($simulatedProjectedKwh - $baselineProjectedKwh, 3);
        $deltaPercent = $baselineProjectedCost > 0
            ? round(($deltaCost / $baselineProjectedCost) * 100, 2)
            : 0.0;

        return [
            'property_id' => $property->id,
            'period' => [
                'month' => (int) $asOf->month,
                'year' => (int) $asOf->year,
                'days_elapsed' => $daysElapsed,
                'days_in_month' => $daysInMonth,
                'remaining_days' => $remainingDays,
            ],
            'tariff' => [
                'rate_per_kwh' => $tariff->ratePerKwh,
                'service_charge' => $tariff->serviceCharge,
                'currency' => $tariff->currency,
                'is_default' => $tariff->isDefault,
            ],
            'baseline' => [
                'actual_kwh_to_date' => round($actualKwhToDate, 3),
                'daily_kwh' => round($baselineDailyKwh, 3),
                'projected_month_kwh' => $baselineProjectedKwh,
                'projected_month_cost' => $baselineProjectedCost,
            ],
            'simulated' => [
                'daily_kwh' => $simulatedDailyKwh,
                'projected_month_kwh' => $simulatedProjectedKwh,
                'projected_month_cost' => $simulatedProjectedCost,
            ],
            'delta' => [
                'kwh' => $deltaKwh,
                'cost' => $deltaCost,
                'percent' => $deltaPercent,
            ],
            'last_month' => [
                'kwh' => round((float) $lastMonthBill['kwh'], 3),
                'total' => round((float) $lastMonthBill['total'], 2),
            ],
            'threshold_kwh' => $thresholdKwh,
            'warnings' => $warnings,
            'appliance_impacts' => $impacts,
        ];
    }
}
