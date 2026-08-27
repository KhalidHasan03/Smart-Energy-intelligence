<?php

namespace App\Domain\Recommendations\Rules;

use App\Domain\Recommendations\RecommendationDraft;
use App\Domain\Recommendations\RecommendationRule;
use App\Models\Appliance;
use App\Models\Property;

/**
 * Old, inefficient cooling appliances running long hours → inverter upgrade.
 */
class InefficientCoolingRule implements RecommendationRule
{
    private const MIN_WATTAGE = 1400;
    private const MIN_HOURS = 6;

    public function evaluate(Property $property): array
    {
        return $property->appliances()
            ->active()
            ->whereHas('category', fn ($q) => $q->where('slug', 'cooling'))
            ->get()
            ->filter(fn (Appliance $a) => (float) $a->wattage >= self::MIN_WATTAGE
                && (float) $a->avg_hours_per_day >= self::MIN_HOURS)
            ->map(fn (Appliance $a) => new RecommendationDraft(
                ruleKey: 'inefficient_cooling',
                title: "Upgrade {$a->name} to an inverter model",
                body: sprintf(
                    '%s draws %.0fW and runs about %.1f hours a day. A 5-star inverter unit of similar capacity typically uses 30-40%% less energy — potentially saving around %.0f kWh per month.',
                    $a->name,
                    (float) $a->wattage,
                    (float) $a->avg_hours_per_day,
                    $this->monthlySavings($a),
                ),
                applianceId: $a->id,
                category: 'cooling',
                estimatedMonthlySavingsKwh: $this->monthlySavings($a),
                priority: 'high',
            ))
            ->values()
            ->all();
    }

    private function monthlySavings(Appliance $appliance): float
    {
        return round($appliance->dailyKwh() * 30 * 0.35, 2);
    }
}
