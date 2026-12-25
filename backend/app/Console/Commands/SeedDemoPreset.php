<?php

namespace App\Console\Commands;

use Database\Seeders\DemoShowcaseSeeder;
use Illuminate\Console\Command;

class SeedDemoPreset extends Command
{
    protected $signature = 'demo:seed
        {preset=hostel_spike : Demo preset to seed (hostel_spike, family_flat, small_office)}
        {--fresh : Run migrate:fresh --seed before seeding the demo preset}
        {--force : Run without confirmation in production}';

    protected $description = 'Seed a realistic demo dataset for showcase presentations';

    public function handle(): int
    {
        $preset = (string) $this->argument('preset');
        $allowed = array_keys(DemoShowcaseSeeder::PRESETS);

        if (! in_array($preset, $allowed, true)) {
            $this->error('Invalid preset. Allowed: '.implode(', ', $allowed));

            return self::FAILURE;
        }

        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Use --force to run demo seeding in production.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', [
                '--seed' => true,
                '--force' => (bool) $this->option('force'),
            ]);
        }

        $this->info("Seeding demo preset: {$preset}");

        $seeder = app(DemoShowcaseSeeder::class);
        $seeder->run($preset);

        $this->info('Demo preset seeded for demo@smartenergy.test / password');

        return self::SUCCESS;
    }
}
