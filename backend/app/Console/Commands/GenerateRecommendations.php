<?php

namespace App\Console\Commands;

use App\Domain\Recommendations\RecommendationEngine;
use Illuminate\Console\Command;

class GenerateRecommendations extends Command
{
    protected $signature = 'recommendations:generate {--property= : Generate for a specific property ID only}';

    protected $description = 'Run rule-based recommendation engine for all active properties';

    public function handle(RecommendationEngine $engine): int
    {
        if ($propertyId = (int) $this->option('property')) {
            $property = \App\Models\Property::findOrFail($propertyId);
            $created = count($engine->generate($property));
        } else {
            $created = $engine->evaluateAll();
        }

        $this->info("Recommendations generated. {$created} new recommendation(s) created.");

        return self::SUCCESS;
    }
}
