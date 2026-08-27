<?php

namespace App\Domain\Alerts\Rules;

use App\Domain\Alerts\AlertDraft;
use App\Domain\Alerts\AlertRule;
use App\Models\Property;
use App\Repositories\DailyConsumptionRepository;

class UnusualUsageRule implements AlertRule
{
    public function __construct(
        private readonly DailyConsumptionRepository $consumptions,
    ) {
    }

    public function evaluate(Property $property): ?AlertDraft
    {
        $rows = $property->dailyConsumptions()
            ->betweenDates(now()->subDays(2)->startOfDay(), now()->endOfDay())
            ->orderBy('date')
            ->get()
            ->keyBy(fn ($row) => $row->date->toDateString());

        $yesterday = $rows->get(now()->subDay()->toDateString());
        $today = $rows->get(now()->toDateString());

        if (! $yesterday || ! $today) {
            return null;
        }

        $baselineMin = (float) \App\Support\Setting::get('unusual_usage_min_baseline_kwh', 0.5);
        $spikePercent = max(10, (int) \App\Support\Setting::get('unusual_usage_spike_percent', 50));

        $yesterdayKwh = (float) $yesterday->total_kwh;
        $todayKwh = (float) $today->total_kwh;

        if ($yesterdayKwh < $baselineMin) {
            return null;
        }

        $changePercent = (($todayKwh - $yesterdayKwh) / $yesterdayKwh) * 100;

        if ($changePercent < $spikePercent) {
            return null;
        }

        return new AlertDraft(
            type: 'unusual_usage',
            severity: $changePercent >= 100 ? 'critical' : 'warning',
            title: "Unusual usage spike at {$property->name}",
            message: sprintf(
                'Usage jumped %.0f%% since yesterday (%.1f kWh → %.1f kWh). If this was not expected, check for appliances left on.',
                $changePercent,
                $yesterdayKwh,
                $todayKwh,
            ),
            payload: [
                'date' => now()->toDateString(),
                'yesterday_kwh' => $yesterdayKwh,
                'today_kwh' => $todayKwh,
                'change_percent' => round($changePercent),
                'spike_threshold_percent' => $spikePercent,
            ],
        );
    }
}
