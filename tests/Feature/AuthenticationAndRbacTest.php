<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesSeeder::class,
            PermissionsSeeder::class,
            RolePermissionsSeeder::class,
            SystemSettingsSeeder::class,
        ]);
    }

    public function test_user_can_login_with_valid_credentials_and_audit_is_recorded(): void
    {
        $user = User::factory()->withRole('Encoder')->create([
            'username' => 'encoder_test',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->post(route('login.attempt'), [
            'username' => 'encoder_test',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $user->id,
            'module' => 'authentication',
            'action' => 'LOGIN_SUCCESS',
        ]);
    }

    public function test_invalid_password_increments_failures_and_locks_account(): void
    {
        $user = User::factory()->withRole('Encoder')->create([
            'username' => 'lock_test',
            'password' => Hash::make('CorrectPass123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'username' => 'lock_test',
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('username');
        }

        $fresh = $user->fresh();
        $this->assertSame(5, $fresh->failed_login_attempts);
        $this->assertTrue($fresh->isLocked());
        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $user->id,
            'action' => 'ACCOUNT_LOCKED',
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->withRole('Encoder')->create([
            'username' => 'inactive_user',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $this->post(route('login.attempt'), [
            'username' => 'inactive_user',
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_trails', [
            'user_id' => $user->id,
            'action' => 'LOGIN_BLOCKED_INACTIVE',
        ]);
    }

    public function test_role_authorization_enforces_module_boundaries(): void
    {
        $encoder = User::factory()->withRole('Encoder')->create();
        $viewer = User::factory()->withRole('Viewer')->create();
        $admin = User::factory()->withRole('Administrator')->create();

        $this->actingAs($encoder)->get(route('birth.create'))->assertOk();
        $this->actingAs($encoder)->get(route('users.index'))->assertForbidden();
        $this->actingAs($encoder)->get(route('backups.index'))->assertForbidden();
        $this->actingAs($encoder)->get(route('settings.index'))->assertForbidden();

        $this->actingAs($viewer)->get(route('birth.index'))->assertOk();
        $this->actingAs($viewer)->get(route('birth.create'))->assertForbidden();
        $this->actingAs($viewer)->get(route('reports.index'))->assertOk();
        $this->actingAs($viewer)->get(route('reports.index', ['report_type' => 'monthly', 'export' => 'csv']))->assertForbidden();

        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('backups.index'))->assertOk();
        $this->actingAs($admin)->get(route('settings.index'))->assertOk();
    }
}
