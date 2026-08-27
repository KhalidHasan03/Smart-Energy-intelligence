<?php

namespace App\Domain\Recommendations;

use App\Models\Property;
use App\Models\Recommendation;

class RecommendationEngine
{
    /** @var list<RecommendationRule> */
    private array $rules;

    public function __construct(?array $rules = null)
    {
        $this->rules = $rules ?? [
            new Rules\InefficientCoolingRule(),
            new Rules\LightingUpgradeRule(),
            new Rules\LongHoursUsageRule(),
            new Rules\AgingApplianceRule(),
            new Rules\CategoryDominanceRule(),
        ];
    }

    /**
     * Generate recommendations for a property, deduplicating against
     * recently generated ones so users are not spammed with repeats.
     *
     * @return list<Recommendation>
     */
    public function generate(Property $property): array
    {
        $dedupDays = max(1, (int) \App\Support\Setting::get('recommendation_dedup_days', 30));
        $created = [];

        foreach ($this->rules as $rule) {
            foreach ($rule->evaluate($property) as $draft) {
                $exists = $property->recommendations()
                    ->where('rule_key', $draft->ruleKey)
                    ->when($draft->applianceId !== null, fn ($q) => $q->where('appliance_id', $draft->applianceId))
                    ->whereIn('status', ['new', 'viewed'])
                    ->where('generated_at', '>=', now()->subDays($dedupDays))
                    ->exists();

                if ($exists) {
                    continue;
                }

                $created[] = Recommendation::create([
                    'property_id' => $property->id,
                    'appliance_id' => $draft->applianceId,
                    'rule_key' => $draft->ruleKey,
                    'title' => $draft->title,
                    'body' => $draft->body,
                    'category' => $draft->category,
                    'estimated_monthly_savings_kwh' => $draft->estimatedMonthlySavingsKwh,
                    'priority' => $draft->priority,
                    'status' => 'new',
                    'generated_at' => now(),
                ]);
            }
        }

        return $created;
    }

    public function evaluateAll(): int
    {
        $total = 0;

        Property::query()->active()->chunkById(100, function ($properties) use (&$total) {
            foreach ($properties as $property) {
                $total += count($this->generate($property));
            }
        });

        return $total;
    }
}
