<?php

namespace App\Console\Commands;

use App\Domain\Alerts\AlertEngine;
use Illuminate\Console\Command;

class EvaluateAlerts extends Command
{
    protected $signature = 'alerts:evaluate {--property= : Evaluate a specific property ID only}';

    protected $description = 'Evaluate high-consumption and unusual-usage alert rules for all active properties';

    public function handle(AlertEngine $engine): int
    {
        if ($propertyId = (int) $this->option('property')) {
            $property = \App\Models\Property::findOrFail($propertyId);
            $created = count($engine->evaluate($property));
        } else {
            $created = $engine->evaluateAll();
        }

        $this->info("Alerts evaluated. {$created} new alert(s) created.");

        return self::SUCCESS;
    }
}
