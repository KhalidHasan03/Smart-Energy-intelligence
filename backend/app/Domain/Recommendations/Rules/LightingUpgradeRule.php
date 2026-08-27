<?php

namespace App\Domain\Recommendations\Rules;

use App\Domain\Recommendations\RecommendationDraft;
use App\Domain\Recommendations\RecommendationRule;
use App\Models\Appliance;
use App\Models\Property;

/**
 * High-wattage lighting → LED replacement.
 */
class LightingUpgradeRule implements RecommendationRule
{
    private const MIN_BULB_WATTAGE = 40;
    private const LED_FACTOR = 0.2;

    public function evaluate(Property $property): array
    {
        return $property->appliances()
            ->active()
            ->with('room')
            ->whereHas('category', fn ($q) => $q->where('slug', 'lighting'))
            ->get()
            ->filter(fn (Appliance $a) => (float) $a->wattage >= self::MIN_BULB_WATTAGE)
            ->map(function (Appliance $a) {
                $savings = round(
                    ((float) $a->wattage - max(5, (float) $a->wattage * self::LED_FACTOR)) / 1000
                    * $a->quantity * (float) $a->avg_hours_per_day * 30,
                    2,
                );

                $location = $a->room?->name ? " in {$a->room->name}" : '';

                return new RecommendationDraft(
                    ruleKey: 'lighting_upgrade',
                    title: "Switch {$a->name} to LED",
                    body: sprintf(
                        '%s%s uses %d × %.0fW for %.1f h/day. Replacing with equivalent LEDs (~%.0fW each) could save roughly %.1f kWh every month.',
                        $a->name,
                        $location,
                        $a->quantity,
                        (float) $a->wattage,
                        (float) $a->avg_hours_per_day,
                        max(5, (float) $a->wattage * self::LED_FACTOR),
                        $savings,
                    ),
                    applianceId: $a->id,
                    category: 'lighting',
                    estimatedMonthlySavingsKwh: $savings,
                    priority: 'medium',
                );
            })
            ->values()
            ->all();
    }
}
