<?php

namespace Tests\Feature\Admin;

use App\Models\ApplianceCategory;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->regularUser = User::factory()->create();
    }

    public function test_regular_users_are_forbidden_from_admin_area(): void
    {
        $this->actingAs($this->regularUser, 'sanctum')
            ->getJson('/api/v1/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_list_users_and_update_roles(): void
    {
        $list = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/users?role=user')
            ->assertOk();

        $this->assertTrue(collect($list->json('data'))->every(fn ($u) => $u['role'] === 'user'));

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$this->regularUser->id}", ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/admin/users/{$this->admin->id}", ['role' => 'user'])
            ->assertUnprocessable();
    }

    public function test_admin_manages_categories(): void
    {
        $created = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'name' => 'Medical Equipment',
                'slug' => 'medical-equipment',
                'color' => '#ff0000',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/admin/categories/{$created['id']}", ['name' => 'Healthcare'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Healthcare');

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/categories/{$created['id']}")
            ->assertOk();
    }

    public function test_category_in_use_is_deactivated_not_deleted(): void
    {
        $category = ApplianceCategory::factory()->create();
        Property::factory()->create()->appliances()->create([
            'appliance_category_id' => $category->id,
            'name' => 'Fridge',
            'wattage' => 150,
            'quantity' => 1,
            'avg_hours_per_day' => 24,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/categories/{$category->id}")
            ->assertOk();

        $this->assertTrue($response->json('deactivated'));
        $this->assertDatabaseHas('appliance_categories', ['id' => $category->id]);
    }

    public function test_admin_updates_settings(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'settings' => ['high_consumption_threshold_percent' => 30],
            ])
            ->assertOk()
            ->assertJsonPath('settings.high_consumption_threshold_percent', 30);

        $this->assertSame(30, \App\Support\Setting::get('high_consumption_threshold_percent'));
    }

    public function test_admin_analytics_returns_system_wide_stats(): void
    {
        Property::factory()->count(3)->create(['user_id' => $this->regularUser->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/analytics')
            ->assertOk()
            ->assertJsonStructure([
                'totals' => ['users', 'properties'],
                'consumption',
                'top_properties',
                'platform_trend_30d',
                'appliance_mix_by_category',
            ]);
    }
}
