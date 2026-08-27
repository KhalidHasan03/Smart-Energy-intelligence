<?php

namespace App\Domain\Consumption;

use App\Models\Appliance;
use App\Models\Property;

class ConsumptionCalculator
{
    /**
     * Total estimated daily kWh for a property based on its active appliances.
     */
    public function propertyDailyKwh(Property $property): float
    {
        return round(
            $property->appliances()->active()->get()->sum(fn (Appliance $a) => $a->dailyKwh()),
            3,
        );
    }

    /**
     * Per-appliance daily kWh breakdown for charts.
     */
    public function applianceBreakdown(Property $property): array
    {
        return $property->appliances()
            ->active()
            ->with('category:id,name,slug,color')
            ->get()
            ->map(fn (Appliance $a) => [
                'appliance_id' => $a->id,
                'name' => $a->name,
                'category' => $a->category?->name,
                'category_color' => $a->category?->color,
                'daily_kwh' => $a->dailyKwh(),
            ])
            ->sortByDesc('daily_kwh')
            ->values()
            ->toArray();
    }

    /**
     * Per-category daily kWh breakdown.
     */
    public function categoryBreakdown(Property $property): array
    {
        $byCategory = [];

        foreach ($property->appliances()->active()->with('category')->get() as $appliance) {
            $key = $appliance->category?->slug ?? 'other';
            $byCategory[$key] ??= [
                'category' => $appliance->category?->name ?? 'Other',
                'color' => $appliance->category?->color,
                'daily_kwh' => 0.0,
            ];
            $byCategory[$key]['daily_kwh'] += $appliance->dailyKwh();
        }

        usort($byCategory, fn ($a, $b) => $b['daily_kwh'] <=> $a['daily_kwh']);

        return array_map(fn ($row) => $row + ['daily_kwh' => round($row['daily_kwh'], 3)], array_values($byCategory));
    }
}
