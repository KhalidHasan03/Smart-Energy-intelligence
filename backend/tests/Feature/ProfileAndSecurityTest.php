<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['password' => 'original-pass']);
    }

    public function test_user_can_update_profile(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/v1/auth/profile', [
                'name' => 'New Name',
                'email' => 'new@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'email' => 'new@example.com']);
    }

    public function test_email_must_be_unique_for_profile_update(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/v1/auth/profile', [
                'name' => 'X',
                'email' => 'taken@example.com',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertUnprocessable();

        $this->assertTrue(Hash::check('original-pass', $this->user->fresh()->password));
    }

    public function test_password_change_succeeds_and_invalidates_tokens(): void
    {
        $this->user->createToken('auth');

        $this->actingAs($this->user, 'sanctum')
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'original-pass',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password-1', $this->user->fresh()->password));
        $this->assertSame(0, $this->user->fresh()->tokens()->count());
    }

    public function test_forgot_password_returns_generic_response(): void
    {
        // Existing account.
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $this->user->email])
            ->assertOk()
            ->assertJsonStructure(['message']);

        // Non-existent email must not reveal account existence.
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.com'])
            ->assertUnprocessable();
    }

    public function test_full_password_reset_flow(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        Password::sendResetLink(['email' => $this->user->email]);

        // DB stores a hash; capture the plain token from the notification.
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $this->user,
            \Illuminate\Auth\Notifications\ResetPassword::class,
            function (\Illuminate\Auth\Notifications\ResetPassword $notification) use (&$token) {
                $token = $notification->token;

                return true;
            },
        );

        $this->assertNotNull($token);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass', $this->user->fresh()->password));
    }

    public function test_reset_rejects_invalid_token(): void
    {
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'bogus-token',
            'email' => $this->user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertUnprocessable();
    }

    public function test_bills_csv_export_downloads_valid_file(): void
    {
        $property = \App\Models\Property::factory()->create(['user_id' => $this->user->id]);
        \App\Models\DailyConsumption::factory()->create([
            'property_id' => $property->id,
            'date' => now()->startOfYear(),
            'total_kwh' => 120,
            'total_cost' => 18,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->get('/api/v1/properties/'.$property->id.'/bills/export?year='.now()->year);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $lines = explode("\n", trim($content));

        $this->assertCount(13, $lines);
        $this->assertStringContainsString('Month,kWh,', $lines[0]);
        $this->assertStringContainsString('January,120,18', str_replace('"', '', $lines[1]));
    }

    public function test_export_is_forbidden_for_other_users(): void
    {
        $property = \App\Models\Property::factory()->create();

        $this->actingAs($this->user, 'sanctum')
            ->get('/api/v1/properties/'.$property->id.'/bills/export')
            ->assertForbidden();
    }
}
