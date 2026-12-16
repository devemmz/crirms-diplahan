<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemLicense;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionsSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesSeeder::class,
            PermissionsSeeder::class,
            RolePermissionsSeeder::class,
            SystemSettingsSeeder::class,
        ]);

        $this->superAdmin = User::factory()->withRole('Super Admin')->create(['username' => 'superadmin_test']);
        $this->admin = User::factory()->withRole('Administrator')->create(['username' => 'admin_test']);
    }

    public function test_only_super_admin_can_add_and_update_deployment_licenses(): void
    {
        $license = SystemLicense::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('settings.licenses.store'), [
                'license_key' => 'FORGED-KEY-001',
                'license_type' => 'LIFETIME',
                'licensed_to' => 'Unauthorized',
                'activation_date' => now()->toDateString(),
                'activation_status' => 'ACTIVE',
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('settings.licenses.status', $license), [
                'activation_status' => 'INACTIVE',
            ])
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->post(route('settings.licenses.store'), [
                'license_key' => 'DEVEMMZ-2026-PRO',
                'license_type' => 'LIFETIME',
                'licensed_to' => 'LGU Diplahan',
                'activation_date' => now()->toDateString(),
                'activation_status' => 'ACTIVE',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('system_licenses', ['license_key' => 'DEVEMMZ-2026-PRO']);

        $this->actingAs($this->superAdmin)
            ->post(route('settings.licenses.status', $license), [
                'activation_status' => 'INACTIVE',
            ])
            ->assertRedirect();

        $this->assertSame('INACTIVE', $license->fresh()->activation_status);
    }

    public function test_administrator_cannot_manage_super_admin_accounts_or_permissions(): void
    {
        $superRole = Role::query()->where('name', 'Super Admin')->firstOrFail();
        $adminRole = Role::query()->where('name', 'Administrator')->firstOrFail();
        $licensePerm = Permission::query()->where('name', 'licenses.manage')->firstOrFail();

        // Admin cannot edit or deactivate Super Admin
        $this->actingAs($this->admin)->get(route('users.edit', $this->superAdmin))->assertForbidden();
        $this->actingAs($this->admin)->post(route('users.toggle', $this->superAdmin))->assertForbidden();

        // Admin cannot create a user with Super Admin role
        $this->actingAs($this->admin)->post(route('users.store'), [
            'username' => 'fake_super',
            'name' => 'Fake Super',
            'role_id' => $superRole->id,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertForbidden();

        // Admin cannot edit Super Admin permissions
        $this->actingAs($this->admin)->put(route('roles.permissions.update', $superRole), [
            'permissions' => [],
        ])->assertForbidden();

        // Admin cannot grant licenses.manage to Administrator role
        $this->actingAs($this->admin)->put(route('roles.permissions.update', $adminRole), [
            'permissions' => [$licensePerm->id],
        ])->assertRedirect();

        $this->assertFalse($adminRole->fresh()->permissions->contains('id', $licensePerm->id));
    }
}
