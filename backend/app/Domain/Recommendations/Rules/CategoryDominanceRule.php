<?php

namespace App\Domain\Recommendations\Rules;

use App\Domain\Recommendations\RecommendationDraft;
use App\Domain\Recommendations\RecommendationRule;
use App\Models\Property;

/**
 * One category dominates total consumption → targeted advice.
 */
class CategoryDominanceRule implements RecommendationRule
{
    private const DOMINANCE_PERCENT = 50;

    private const ADVICE = [
        'cooling' => 'Set thermostats to 24-26°C, clean filters monthly, and use fans alongside the AC to distribute cool air.',
        'heating' => 'Lower thermostat by 1-2°C, seal drafts around windows and doors, and heat only occupied rooms.',
        'water_heating' => 'Reduce water heater temperature to 60°C, insulate pipes, and shorten showers.',
        'lighting' => 'Maximise natural light, switch off lights when leaving rooms, and consider motion sensors for hallways.',
    ];

    public function evaluate(Property $property): array
    {
        $calculator = new \App\Domain\Consumption\ConsumptionCalculator();
        $breakdown = $calculator->categoryBreakdown($property);

        if (count($breakdown) < 2) {
            return [];
        }

        $total = array_sum(array_column($breakdown, 'daily_kwh'));

        if ($total <= 0) {
            return [];
        }

        $top = $breakdown[0];
        $percent = ($top['daily_kwh'] / $total) * 100;

        if ($percent < self::DOMINANCE_PERCENT) {
            return [];
        }

        $slug = \App\Models\ApplianceCategory::query()
            ->where('name', $top['category'])
            ->value('slug');

        $advice = self::ADVICE[$slug] ?? 'Audit appliances in this category — reducing their runtime offers the biggest savings opportunity.';

        return [
            new RecommendationDraft(
                ruleKey: 'category_dominance_'.$slug,
                title: sprintf('%s accounts for %.0f%% of your usage', $top['category'], $percent),
                body: sprintf(
                    '%s alone makes up %.0f%% of your estimated daily consumption (%.1f kWh). %s',
                    $top['category'],
                    $percent,
                    $top['daily_kwh'],
                    $advice,
                ),
                category: $slug,
                estimatedMonthlySavingsKwh: round($top['daily_kwh'] * 30 * 0.15, 2),
                priority: 'high',
            ),
        ];
    }
}
