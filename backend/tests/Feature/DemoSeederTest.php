<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\DailyConsumption;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Recommendation;
use App\Models\User;
use Database\Seeders\DemoShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_showcase_seeder_creates_populated_hostel_preset(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        $this->artisan('demo:seed', ['preset' => 'hostel_spike', '--force' => true])
            ->assertExitCode(0);

        $demo = User::where('email', 'demo@smartenergy.test')->firstOrFail();
        $property = Property::where('user_id', $demo->id)->where('name', 'Sunrise Student Hostel')->firstOrFail();

        $this->assertSame('hostel', $property->type);
        $this->assertTrue($property->rooms()->count() >= 3);
        $this->assertTrue($property->appliances()->count() >= 6);
        $this->assertTrue($property->tariffs()->count() >= 1);
        $this->assertTrue(DailyConsumption::where('property_id', $property->id)->count() >= 45);
        $this->assertTrue(
            DailyConsumption::where('property_id', $property->id)->where('source', 'meter_reading')->exists()
        );
        $this->assertTrue(MeterReading::where('property_id', $property->id)->count() >= 3);
        $this->assertTrue(Alert::where('property_id', $property->id)->count() >= 1);
        $this->assertTrue(Recommendation::where('property_id', $property->id)->count() >= 1);
    }

    public function test_demo_showcase_seeder_supports_multiple_presets(): void
    {
        $seeder = app(DemoShowcaseSeeder::class);
        $seeder->run('family_flat');
        $seeder->run('small_office');

        $demo = User::where('email', 'demo@smartenergy.test')->firstOrFail();

        $this->assertTrue(Property::where('user_id', $demo->id)->where('name', 'Lakeview Family Flat')->exists());
        $this->assertTrue(Property::where('user_id', $demo->id)->where('name', 'Agile Works Office')->exists());
    }

    public function test_demo_seed_command_rejects_invalid_preset(): void
    {
        $this->artisan('demo:seed', ['preset' => 'unknown', '--force' => true])
            ->assertExitCode(1);
    }
}
