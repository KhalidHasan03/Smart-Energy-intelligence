<?php

namespace App\Domain\Recommendations\Rules;

use App\Domain\Recommendations\RecommendationDraft;
use App\Domain\Recommendations\RecommendationRule;
use App\Models\Appliance;
use App\Models\Property;

/**
 * Appliances that run very long hours → scheduling/timer opportunities.
 */
class LongHoursUsageRule implements RecommendationRule
{
    private const MIN_HOURS = 12;
    private const MIN_DAILY_KWH = 0.5;

    public function evaluate(Property $property): array
    {
        return $property->appliances()
            ->active()
            ->get()
            ->filter(fn (Appliance $a) => (float) $a->avg_hours_per_day >= self::MIN_HOURS
                && $a->dailyKwh() >= self::MIN_DAILY_KWH)
            ->map(fn (Appliance $a) => new RecommendationDraft(
                ruleKey: 'long_hours_usage',
                title: "Reduce runtime of {$a->name}",
                body: sprintf(
                    '%s runs about %.1f hours daily (%.1f kWh). Cutting just 2 hours per day with a timer or schedule would save roughly %.1f kWh per month without affecting comfort much.',
                    $a->name,
                    (float) $a->avg_hours_per_day,
                    $a->dailyKwh(),
                    round(($a->dailyKwh() / max(0.1, (float) $a->avg_hours_per_day)) * 2 * 30, 2),
                ),
                applianceId: $a->id,
                category: $a->category?->slug,
                estimatedMonthlySavingsKwh: round(($a->dailyKwh() / max(0.1, (float) $a->avg_hours_per_day)) * 2 * 30, 2),
                priority: 'medium',
            ))
            ->values()
            ->all();
    }
}
