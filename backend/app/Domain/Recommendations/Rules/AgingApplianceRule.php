<?php

namespace App\Domain\Recommendations\Rules;

use App\Domain\Recommendations\RecommendationDraft;
use App\Domain\Recommendations\RecommendationRule;
use App\Models\Appliance;
use App\Models\Property;

/**
 * Ageing appliances (>10 years) known to lose efficiency.
 */
class AgingApplianceRule implements RecommendationRule
{
    private const AGE_YEARS = 10;

    private const ELIGIBLE_SLUGS = ['cooling', 'kitchen', 'laundry'];

    public function evaluate(Property $property): array
    {
        return $property->appliances()
            ->active()
            ->whereNotNull('purchase_year')
            ->where('purchase_year', '<=', now()->year - self::AGE_YEARS)
            ->whereHas('category', fn ($q) => $q->whereIn('slug', self::ELIGIBLE_SLUGS))
            ->get()
            ->map(fn (Appliance $a) => new RecommendationDraft(
                ruleKey: 'aging_appliance',
                title: "{$a->name} may be due for replacement",
                body: sprintf(
                    '%s was purchased around %d. Appliances this age can consume 15-25%% more energy than modern equivalents of the same rating. When it needs replacing, prioritise a high star-rating model.',
                    $a->name,
                    $a->purchase_year,
                ),
                applianceId: $a->id,
                category: $a->category?->slug,
                estimatedMonthlySavingsKwh: round($a->dailyKwh() * 30 * 0.2, 2),
                priority: 'low',
            ))
            ->values()
            ->all();
    }
}
