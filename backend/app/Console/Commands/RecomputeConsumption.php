<?php

namespace App\Console\Commands;

use App\Domain\Consumption\ConsumptionService;
use App\Models\Property;
use Illuminate\Console\Command;

class RecomputeConsumption extends Command
{
    protected $signature = 'consumption:recompute
        {--property=* : Specific property IDs}
        {--from= : Start date (Y-m-d), defaults to start of current month}';

    protected $description = 'Recompute estimated daily consumption rows from appliance data';

    public function handle(ConsumptionService $service): int
    {
        $from = $this->option('from') ? now()->parse($this->option('from'))->startOfDay() : now()->startOfMonth();

        $query = Property::query()->active();
        if ($ids = array_map('intval', (array) $this->option('property'))) {
            $query->whereIn('id', $ids);
        }

        $count = 0;
        $query->chunkById(100, function ($properties) use ($service, $from, &$count) {
            foreach ($properties as $property) {
                $service->recomputeEstimates($property, max($from, now()->startOfDay()), now());
                $count++;
            }
        });

        $this->info("Recomputed consumption for {$count} property(ies).");

        return self::SUCCESS;
    }
}
