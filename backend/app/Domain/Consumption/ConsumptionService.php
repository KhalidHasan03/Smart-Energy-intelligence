<?php

namespace App\Domain\Consumption;

use App\Domain\Billing\BillingService;
use App\Models\MeterReading;
use App\Models\Property;
use App\Repositories\DailyConsumptionRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ConsumptionService
{
    public function __construct(
        private readonly ConsumptionCalculator $calculator,
        private readonly BillingService $billing,
        private readonly DailyConsumptionRepository $consumptions,
    ) {
    }

    /**
     * Recompute estimated daily consumption rows in [from, to] using current appliance data.
     * Days already derived from meter readings are preserved.
     */
    public function recomputeEstimates(Property $property, ?Carbon $from = null, ?Carbon $to = null): void
    {
        $from ??= now()->startOfMonth();
        $to ??= now();

        $dailyKwh = $this->calculator->propertyDailyKwh($property);
        $meteredDates = $this->meteredDates($property, $from, $to);

        DB::transaction(function () use ($property, $from, $to, $dailyKwh, $meteredDates) {
            foreach ($from->range($to) as $date) {
                if ($this->isMetered($meteredDates, $date)) {
                    continue;
                }

                $rate = $this->billing->resolveTariff($property, $date->toDateString());
                $this->consumptions->upsertDaily(
                    $property,
                    $date,
                    $dailyKwh,
                    $this->billing->costForKwh($dailyKwh, $rate->ratePerKwh),
                    'appliance_estimate',
                );
            }
        });
    }

    /**
     * Called when appliances change: recompute today forward so history stays immutable.
     */
    public function recomputeFromToday(Property $property): void
    {
        $this->recomputeEstimates($property, now()->startOfDay(), now());
    }

    /**
     * Ingest a manual meter reading. Consumed kWh between consecutive readings is
     * distributed across the covered days proportionally to appliance estimates,
     * giving real-world accuracy while keeping daily granularity.
     */
    public function applyMeterReading(Property $property, MeterReading $reading): MeterReading
    {
        $previous = $property->meterReadings()
            ->where('reading_date', '<', $reading->reading_date)
            ->orderByDesc('reading_date')
            ->first();

        $previousValue = $previous?->reading_value;
        $consumed = null;

        if ($previousValue !== null && (float) $reading->reading_value >= (float) $previousValue) {
            $consumed = round((float) $reading->reading_value - (float) $previousValue, 3);
        }

        $reading->forceFill([
            'previous_value' => $previousValue,
            'consumed_kwh' => $consumed,
        ])->save();

        if ($consumed !== null && $consumed > 0) {
            $this->distributeActualConsumption($property, $previous->reading_date, $reading->reading_date, $consumed);
        }

        return $reading->refresh();
    }

    /**
     * Scale estimate-based rows within a reading interval to match actual consumption.
     */
    private function distributeActualConsumption(Property $property, Carbon $fromDate, Carbon $toDate, float $actualKwh): void
    {
        $from = $fromDate->copy()->addDay()->startOfDay();
        $to = $toDate->copy()->endOfDay();

        if ($from->greaterThan($to)) {
            // Reading on consecutive day: attribute all consumption to that day.
            $to = $toDate->copy();
            $from = $toDate->copy();
        }

        $rows = $this->consumptions->getRange($property, $from, $to)->keyBy(
            fn ($row) => $row->date->toDateString(),
        );

        $estimatedTotal = 0.0;
        $dates = [];

        foreach ($from->range($to) as $date) {
            $dates[] = $date->copy();
            $estimatedTotal += (float) ($rows[$date->toDateString()]->total_kwh ?? $this->calculator->propertyDailyKwh($property));
        }

        $factor = $estimatedTotal > 0 ? $actualKwh / $estimatedTotal : 1.0;

        DB::transaction(function () use ($dates, $rows, $factor, $property, $actualKwh) {
            $distributed = 0.0;
            $lastIndex = count($dates) - 1;

            foreach ($dates as $index => $date) {
                $base = (float) ($rows[$date->toDateString()]->total_kwh ?? 0);
                $isLast = $index === $lastIndex;

                // Rounding correction lands on the last day of the interval.
                $kwh = $isLast
                    ? round($actualKwh - $distributed, 3)
                    : round($base * $factor, 3);
                $distributed += $kwh;

                $rate = $this->billing->resolveTariff($property, $date->toDateString());
                $this->consumptions->upsertDaily(
                    $property,
                    $date,
                    max(0, $kwh),
                    $this->billing->costForKwh(max(0, $kwh), $rate->ratePerKwh),
                    'meter_reading',
                );
            }
        });
    }

    private function meteredDates(Property $property, Carbon $from, Carbon $to): array
    {
        return $property->dailyConsumptions()
            ->where('source', 'meter_reading')
            ->betweenDates($from, $to)
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->all();
    }

    private function isMetered(array $meteredDates, Carbon $date): bool
    {
        return in_array($date->toDateString(), $meteredDates, true);
    }
}
