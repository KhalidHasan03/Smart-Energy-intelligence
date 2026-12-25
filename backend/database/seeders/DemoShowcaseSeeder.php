<?php

namespace Database\Seeders;

use App\Domain\Alerts\AlertEngine;
use App\Domain\Consumption\ConsumptionCalculator;
use App\Domain\Recommendations\RecommendationEngine;
use App\Models\Alert;
use App\Models\Appliance;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Recommendation;
use App\Models\Room;
use App\Models\Tariff;
use App\Models\User;
use App\Support\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoShowcaseSeeder extends Seeder
{
    public const PRESETS = [
        'hostel_spike' => 'Hostel Spike',
        'family_flat' => 'Family Flat',
        'small_office' => 'Small Office',
    ];

    public function run(?string $preset = 'hostel_spike'): void
    {
        $preset = $preset ?: 'hostel_spike';

        if (! array_key_exists($preset, self::PRESETS)) {
            throw new RuntimeException('Unknown demo preset: '.$preset);
        }

        $this->call([
            ApplianceCategorySeeder::class,
            SettingSeeder::class,
        ]);

        Setting::set('default_currency', 'BDT');
        Setting::set('default_tariff_rate', 7.5);
        Setting::set('default_service_charge', 120);

        $demo = User::updateOrCreate(
            ['email' => 'demo@smartenergy.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        $config = $this->presetConfig($preset);

        $property = Property::updateOrCreate(
            ['user_id' => $demo->id, 'name' => $config['property']['name']],
            [
                ...$config['property'],
                'user_id' => $demo->id,
                'is_active' => true,
            ],
        );

        $this->resetPropertyData($property);
        $rooms = $this->seedRooms($property, $config['rooms']);
        $this->seedAppliances($property, $rooms, $config['appliances']);
        $this->seedTariff($property, $config['tariff']);
        $this->seedConsumptionHistory($property, $config);
        $this->seedMeterReadings($property, $config);

        app(AlertEngine::class)->evaluate($property);
        $this->ensureShowcaseAlert($property);
        app(RecommendationEngine::class)->generate($property);
        $this->ensureShowcaseRecommendation($property);
    }

    private function presetConfig(string $preset): array
    {
        return match ($preset) {
            'hostel_spike' => [
                'property' => [
                    'name' => 'Sunrise Student Hostel',
                    'type' => 'hostel',
                    'address' => '12 Campus Road',
                    'city' => 'Dhaka',
                    'country' => 'Bangladesh',
                    'currency' => 'BDT',
                    'occupants' => 18,
                    'area_sqft' => 4200,
                    'has_rooms' => true,
                ],
                'tariff' => ['rate_per_kwh' => 7.8, 'service_charge' => 150, 'currency' => 'BDT'],
                'days' => 60,
                'spike_days' => [0, 2, 8, 9, 15, 16],
                'spike_multiplier' => 1.6,
                'meter_interval_days' => 7,
                'meter_actual_factor' => 0.96,
                'rooms' => [
                    ['name' => 'Room A', 'room_type' => 'bedroom', 'floor' => 1],
                    ['name' => 'Room B', 'room_type' => 'bedroom', 'floor' => 1],
                    ['name' => 'Common Lounge', 'room_type' => 'living_room', 'floor' => 1],
                    ['name' => 'Kitchen', 'room_type' => 'kitchen', 'floor' => 1],
                ],
                'appliances' => [
                    ['name' => 'AC Unit A', 'category' => 'cooling', 'room' => 'Room A', 'wattage' => 1800, 'quantity' => 1, 'avg_hours_per_day' => 10, 'star_rating' => 2, 'purchase_year' => 2018],
                    ['name' => 'AC Unit B', 'category' => 'cooling', 'room' => 'Room B', 'wattage' => 1600, 'quantity' => 1, 'avg_hours_per_day' => 9, 'star_rating' => 3, 'purchase_year' => 2019],
                    ['name' => 'Ceiling Fans', 'category' => 'cooling', 'room' => 'Common Lounge', 'wattage' => 75, 'quantity' => 6, 'avg_hours_per_day' => 14],
                    ['name' => 'LED Tubes', 'category' => 'lighting', 'room' => 'Common Lounge', 'wattage' => 20, 'quantity' => 12, 'avg_hours_per_day' => 10],
                    ['name' => 'Study Lights', 'category' => 'lighting', 'room' => 'Room A', 'wattage' => 12, 'quantity' => 6, 'avg_hours_per_day' => 6],
                    ['name' => 'Refrigerator', 'category' => 'kitchen', 'room' => 'Kitchen', 'wattage' => 180, 'quantity' => 1, 'avg_hours_per_day' => 24, 'purchase_year' => 2020],
                    ['name' => 'Water Pump', 'category' => 'other', 'room' => 'Kitchen', 'wattage' => 750, 'quantity' => 1, 'avg_hours_per_day' => 2],
                    ['name' => 'Wi-Fi Router', 'category' => 'computing-office', 'room' => 'Common Lounge', 'wattage' => 12, 'quantity' => 2, 'avg_hours_per_day' => 24],
                ],
            ],
            'family_flat' => [
                'property' => [
                    'name' => 'Lakeview Family Flat',
                    'type' => 'home',
                    'address' => 'House 8, Lake Road',
                    'city' => 'Dhaka',
                    'country' => 'Bangladesh',
                    'currency' => 'BDT',
                    'occupants' => 4,
                    'area_sqft' => 1250,
                    'has_rooms' => true,
                ],
                'tariff' => ['rate_per_kwh' => 7.2, 'service_charge' => 100, 'currency' => 'BDT'],
                'days' => 45,
                'spike_days' => [0, 12],
                'spike_multiplier' => 1.25,
                'meter_interval_days' => 10,
                'meter_actual_factor' => 0.98,
                'rooms' => [
                    ['name' => 'Master Bedroom', 'room_type' => 'bedroom', 'floor' => 5],
                    ['name' => 'Living Room', 'room_type' => 'living_room', 'floor' => 5],
                    ['name' => 'Kitchen', 'room_type' => 'kitchen', 'floor' => 5],
                ],
                'appliances' => [
                    ['name' => 'Inverter AC', 'category' => 'cooling', 'room' => 'Master Bedroom', 'wattage' => 1200, 'quantity' => 1, 'avg_hours_per_day' => 7, 'star_rating' => 5, 'purchase_year' => 2023],
                    ['name' => 'Ceiling Fans', 'category' => 'cooling', 'room' => 'Living Room', 'wattage' => 70, 'quantity' => 3, 'avg_hours_per_day' => 10],
                    ['name' => 'LED Lights', 'category' => 'lighting', 'room' => 'Living Room', 'wattage' => 10, 'quantity' => 8, 'avg_hours_per_day' => 6],
                    ['name' => 'Refrigerator', 'category' => 'kitchen', 'room' => 'Kitchen', 'wattage' => 150, 'quantity' => 1, 'avg_hours_per_day' => 24, 'purchase_year' => 2022],
                    ['name' => 'TV', 'category' => 'entertainment', 'room' => 'Living Room', 'wattage' => 110, 'quantity' => 1, 'avg_hours_per_day' => 4],
                    ['name' => 'Washing Machine', 'category' => 'laundry', 'room' => 'Kitchen', 'wattage' => 500, 'quantity' => 1, 'avg_hours_per_day' => 1],
                ],
            ],
            'small_office' => [
                'property' => [
                    'name' => 'Agile Works Office',
                    'type' => 'office',
                    'address' => 'Plot 22, Software Avenue',
                    'city' => 'Dhaka',
                    'country' => 'Bangladesh',
                    'currency' => 'BDT',
                    'occupants' => 12,
                    'area_sqft' => 1800,
                    'has_rooms' => true,
                ],
                'tariff' => ['rate_per_kwh' => 8.5, 'service_charge' => 200, 'currency' => 'BDT'],
                'days' => 45,
                'spike_days' => [0, 5, 6, 13],
                'spike_multiplier' => 1.25,
                'meter_interval_days' => 7,
                'meter_actual_factor' => 1.02,
                'rooms' => [
                    ['name' => 'Open Workspace', 'room_type' => 'office', 'floor' => 3],
                    ['name' => 'Meeting Room', 'room_type' => 'office', 'floor' => 3],
                    ['name' => 'Pantry', 'room_type' => 'kitchen', 'floor' => 3],
                ],
                'appliances' => [
                    ['name' => 'Office AC', 'category' => 'cooling', 'room' => 'Open Workspace', 'wattage' => 2000, 'quantity' => 2, 'avg_hours_per_day' => 8, 'star_rating' => 3, 'purchase_year' => 2021],
                    ['name' => 'Workstations', 'category' => 'computing-office', 'room' => 'Open Workspace', 'wattage' => 180, 'quantity' => 10, 'avg_hours_per_day' => 8],
                    ['name' => 'Printer', 'category' => 'computing-office', 'room' => 'Open Workspace', 'wattage' => 400, 'quantity' => 1, 'avg_hours_per_day' => 2],
                    ['name' => 'LED Panels', 'category' => 'lighting', 'room' => 'Open Workspace', 'wattage' => 36, 'quantity' => 10, 'avg_hours_per_day' => 9],
                    ['name' => 'Meeting Room Screen', 'category' => 'entertainment', 'room' => 'Meeting Room', 'wattage' => 150, 'quantity' => 1, 'avg_hours_per_day' => 3],
                    ['name' => 'Coffee Machine', 'category' => 'kitchen', 'room' => 'Pantry', 'wattage' => 900, 'quantity' => 1, 'avg_hours_per_day' => 2],
                ],
            ],
        };
    }

    private function resetPropertyData(Property $property): void
    {
        $property->alerts()->delete();
        $property->recommendations()->delete();
        $property->dailyConsumptions()->delete();
        $property->meterReadings()->delete();
        $property->appliances()->delete();
        $property->rooms()->delete();
        $property->tariffs()->delete();
    }

    private function seedRooms(Property $property, array $roomConfigs): array
    {
        $rooms = [];

        foreach ($roomConfigs as $config) {
            $rooms[$config['name']] = Room::create([
                'property_id' => $property->id,
                'name' => $config['name'],
                'room_type' => $config['room_type'],
                'floor' => $config['floor'] ?? 0,
            ]);
        }

        return $rooms;
    }

    private function seedAppliances(Property $property, array $rooms, array $applianceConfigs): void
    {
        $categories = ApplianceCategory::query()->get()->keyBy('slug');

        foreach ($applianceConfigs as $config) {
            $category = $categories->get($config['category']);

            if (! $category) {
                throw new RuntimeException('Missing appliance category slug: '.$config['category']);
            }

            Appliance::create([
                'property_id' => $property->id,
                'room_id' => isset($config['room'], $rooms[$config['room']]) ? $rooms[$config['room']]->id : null,
                'appliance_category_id' => $category->id,
                'name' => $config['name'],
                'brand' => $config['brand'] ?? null,
                'model' => $config['model'] ?? null,
                'wattage' => $config['wattage'],
                'quantity' => $config['quantity'] ?? 1,
                'avg_hours_per_day' => $config['avg_hours_per_day'],
                'purchase_year' => $config['purchase_year'] ?? null,
                'star_rating' => $config['star_rating'] ?? null,
                'is_active' => true,
            ]);
        }
    }

    private function seedTariff(Property $property, array $tariff): void
    {
        Tariff::create([
            'property_id' => $property->id,
            'rate_per_kwh' => $tariff['rate_per_kwh'],
            'service_charge' => $tariff['service_charge'],
            'currency' => $tariff['currency'],
            'effective_from' => now()->subDays(90)->toDateString(),
        ]);
    }

    private function seedConsumptionHistory(Property $property, array $config): void
    {
        $calculator = app(ConsumptionCalculator::class);
        $baseDailyKwh = $calculator->propertyDailyKwh($property);
        $rate = (float) $config['tariff']['rate_per_kwh'];
        $start = now()->subDays($config['days'] - 1)->startOfDay();
        $end = now()->startOfDay();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $daysAgo = (int) $date->diffInDays($end);
            $multiplier = 1.0;

            if (in_array($daysAgo, $config['spike_days'], true)) {
                $multiplier = $config['spike_multiplier'];
            } elseif ($daysAgo > 25) {
                $multiplier = 0.88;
            } elseif ($daysAgo % 7 === 0) {
                $multiplier = 0.92;
            }

            $kwh = round($baseDailyKwh * $multiplier, 3);

            DailyConsumption::updateOrCreate(
                ['property_id' => $property->id, 'date' => $date->toDateString()],
                [
                    'total_kwh' => $kwh,
                    'total_cost' => round($kwh * $rate, 2),
                    'source' => 'appliance_estimate',
                ],
            );
        }
    }

    private function seedMeterReadings(Property $property, array $config): void
    {
        $interval = max(5, (int) $config['meter_interval_days']);
        $factor = (float) $config['meter_actual_factor'];
        $start = now()->subDays($config['days'] - 1)->startOfDay();
        $end = now()->startOfDay();
        $cursor = $start->copy()->addDays($interval - 1);
        $meterValue = 1000.0;

        $this->storeReading($property, $start->copy(), round($meterValue, 2), 'Initial baseline reading');

        while ($cursor->lte($end)) {
            $previousDate = $property->meterReadings()->orderByDesc('reading_date')->value('reading_date');
            $previous = $previousDate ? Carbon::parse($previousDate)->startOfDay() : $start->copy();
            $from = $previous->copy()->addDay();
            $to = $cursor->copy();

            if ($from->gt($to)) {
                $cursor->addDays($interval);
                continue;
            }

            $estimated = (float) $property->dailyConsumptions()
                ->where('date', '>=', $from->toDateString())
                ->where('date', '<=', $to->toDateString())
                ->sum('total_kwh');
            $actual = max(0.1, round($estimated * $factor, 2));
            $meterValue += $actual;

            $this->storeReading(
                $property,
                $to,
                round($meterValue, 2),
                $to->isSameDay($end) ? 'Latest meter reading (demo)' : 'Scheduled meter reading (demo)',
            );

            $cursor->addDays($interval);
        }

        if (! $property->meterReadings()->whereDate('reading_date', $end)->exists()) {
            $previousDate = $property->meterReadings()->orderByDesc('reading_date')->value('reading_date');
            $previous = $previousDate ? Carbon::parse($previousDate)->startOfDay() : $start->copy();
            $from = $previous->copy()->addDay();
            $estimated = (float) $property->dailyConsumptions()
                ->where('date', '>=', $from->toDateString())
                ->where('date', '<=', $end->toDateString())
                ->sum('total_kwh');
            $actual = max(0.1, round($estimated * $factor, 2));
            $meterValue += $actual;
            $this->storeReading($property, $end, round($meterValue, 2), 'Latest meter reading (demo)');
        }
    }

    private function storeReading(Property $property, Carbon $date, float $value, string $note): void
    {
        $reading = MeterReading::updateOrCreate(
            ['property_id' => $property->id, 'reading_date' => $date->toDateString()],
            ['reading_value' => $value, 'notes' => $note],
        );

        app(\App\Domain\Consumption\ConsumptionService::class)->applyMeterReading($property, $reading);
    }

    private function ensureShowcaseAlert(Property $property): void
    {
        if ($property->alerts()->exists()) {
            return;
        }

        Alert::create([
            'property_id' => $property->id,
            'user_id' => $property->user_id,
            'type' => 'high_consumption',
            'severity' => 'warning',
            'title' => "High consumption at {$property->name}",
            'message' => 'Today\'s usage is above your recent average. Check cooling appliances and peak-hour usage.',
            'payload' => ['source' => 'demo_seed'],
            'triggered_at' => now(),
        ]);
    }

    private function ensureShowcaseRecommendation(Property $property): void
    {
        if ($property->recommendations()->exists()) {
            return;
        }

        Recommendation::create([
            'property_id' => $property->id,
            'appliance_id' => $property->appliances()->where('is_active', true)->value('id'),
            'rule_key' => 'demo_general_tip',
            'title' => 'Reduce peak-hour cooling load',
            'body' => 'Shift heavy appliance usage outside peak hours and raise AC setpoint by 1C to cut monthly cost.',
            'category' => 'Cooling',
            'estimated_monthly_savings_kwh' => 18.0,
            'priority' => 'high',
            'status' => 'new',
            'generated_at' => now(),
        ]);
    }
}
