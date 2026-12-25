<?php

namespace Database\Seeders;

use App\Support\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'default_currency' => 'USD',
            'default_tariff_rate' => 0.15,
            'default_service_charge' => 0,
            'high_consumption_threshold_percent' => 20,
            'unusual_usage_spike_percent' => 50,
            'unusual_usage_min_baseline_kwh' => 0.5,
            'alert_dedup_days' => 3,
            'recommendation_dedup_days' => 30,
            'co2_kg_per_kwh' => 0.62,
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::get($key) === null) {
                Setting::set($key, $value);
            }
        }
    }
}
