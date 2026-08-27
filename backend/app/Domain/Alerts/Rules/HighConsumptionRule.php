<?php

namespace App\Domain\Alerts\Rules;

use App\Domain\Alerts\AlertDraft;
use App\Domain\Alerts\AlertRule;
use App\Models\Property;
use App\Repositories\DailyConsumptionRepository;

class HighConsumptionRule implements AlertRule
{
    public function __construct(
        private readonly DailyConsumptionRepository $consumptions,
    ) {
    }

    public function evaluate(Property $property): ?AlertDraft
    {
        $today = now()->startOfDay();
        $todayRow = $property->dailyConsumptions()->whereDate('date', $today)->first();

        if (! $todayRow) {
            return null;
        }

        $average = $this->consumptions->trailingAverageKwh($property->id, $today->copy()->subDay(), 7);

        if ($average === null || $average <= 0) {
            return null;
        }

        $thresholdPercent = max(5, (int) \App\Support\Setting::get('high_consumption_threshold_percent', 20));
        $limit = $average * (1 + $thresholdPercent / 100);
        $todayKwh = (float) $todayRow->total_kwh;

        if ($todayKwh <= $limit) {
            return null;
        }

        $excessPercent = round((($todayKwh - $average) / $average) * 100);

        return new AlertDraft(
            type: 'high_consumption',
            severity: $excessPercent >= 40 ? 'critical' : 'warning',
            title: "High consumption at {$property->name}",
            message: sprintf(
                "Today's usage (%.1f kWh) is %d%% above your 7-day average (%.1f kWh). Review recently used appliances to keep your bill on track.",
                $todayKwh,
                $excessPercent,
                $average,
            ),
            payload: [
                'date' => $today->toDateString(),
                'today_kwh' => $todayKwh,
                'trailing_average_kwh' => round($average, 3),
                'threshold_percent' => $thresholdPercent,
                'excess_percent' => $excessPercent,
            ],
        );
    }
}
