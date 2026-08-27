<?php

namespace App\Domain\Alerts;

use App\Models\Alert;
use App\Models\Property;
use App\Repositories\DailyConsumptionRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AlertEngine
{
    public function __construct(
        private readonly DailyConsumptionRepository $consumptions,
    ) {
    }

    /**
     * Run all rules for a property and persist new alerts,
     * respecting the per-type deduplication window.
     *
     * @return list<Alert>
     */
    public function evaluate(Property $property, ?Carbon $onDate = null): array
    {
        $onDate ??= now()->startOfDay();

        $rules = [
            new Rules\HighConsumptionRule($this->consumptions),
            new Rules\UnusualUsageRule($this->consumptions),
        ];

        $dedupDays = max(1, (int) \App\Support\Setting::get('alert_dedup_days', 3));
        $created = [];

        DB::transaction(function () use ($property, $rules, $onDate, $dedupDays, &$created) {
            foreach ($rules as $rule) {
                $draft = $rule->evaluate($property);

                if ($draft === null || $this->recentlyTriggered($property, $draft->type, $onDate, $dedupDays)) {
                    continue;
                }

                $created[] = Alert::create([
                    'property_id' => $property->id,
                    'user_id' => $property->user_id,
                    'type' => $draft->type,
                    'severity' => $draft->severity,
                    'title' => $draft->title,
                    'message' => $draft->message,
                    'payload' => $draft->payload,
                    'triggered_at' => now(),
                ]);
            }
        });

        return $created;
    }

    /**
     * Evaluate every active property (used by the scheduled command).
     */
    public function evaluateAll(): int
    {
        $total = 0;

        Property::query()->active()->with('user')->chunkById(100, function ($properties) use (&$total) {
            foreach ($properties as $property) {
                $total += count($this->evaluate($property));
            }
        });

        return $total;
    }

    private function recentlyTriggered(Property $property, string $type, Carbon $onDate, int $days): bool
    {
        return $property->alerts()
            ->where('type', $type)
            ->where('triggered_at', '>=', $onDate->copy()->subDays($days))
            ->exists();
    }
}
