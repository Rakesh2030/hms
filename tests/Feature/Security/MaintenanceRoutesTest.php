<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MaintenanceRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Doctor']);
        Role::firstOrCreate(['name' => 'Patient']);
    }

    public function test_public_fix_and_seed_routes_are_removed(): void
    {
        $this->get('/fix')->assertNotFound();
        $this->get('/seed')->assertNotFound();
    }

    public function test_guest_cannot_access_admin_maintenance_endpoint(): void
    {
        $this->post('/admin/maintenance/clear-cache')
            ->assertRedirect(route('login'));

        $this->postJson('/admin/maintenance/clear-cache')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_access_admin_maintenance_endpoint(): void
    {
        $doctor = User::factory()->create();
        $doctor->assignRole('Doctor');

        $patient = User::factory()->create();
        $patient->assignRole('Patient');

        $this->actingAs($doctor)
            ->post('/admin/maintenance/clear-cache')
            ->assertForbidden();

        $this->actingAs($patient)
            ->postJson('/admin/maintenance/clear-cache')
            ->assertForbidden();
    }

    public function test_get_method_is_not_allowed_for_admin_maintenance_endpoint(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->get('/admin/maintenance/clear-cache')
            ->assertMethodNotAllowed();
    }

    public function test_admin_can_execute_cache_clear_maintenance_endpoint(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        Artisan::shouldReceive('call')
            ->once()
            ->with('optimize:clear')
            ->andReturn(0);

        Artisan::shouldReceive('call')
            ->zeroOrMoreTimes()
            ->with('storage:link')
            ->andReturn(0);

        $this->actingAs($admin)
            ->postJson('/admin/maintenance/clear-cache')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'message' => 'Application caches cleared successfully.',
            ]);
    }

    public function test_hms_maintain_command_blocks_seeding_in_production_without_force(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('hms:maintain', ['--seed' => true])
            ->expectsOutput('Refusing to run database seeder in production without --force.')
            ->assertExitCode(1);
    }
}
