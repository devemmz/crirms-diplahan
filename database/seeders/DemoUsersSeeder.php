<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && env('CRIRMS_SEED_DEMO_USERS', false) !== true) {
            return;
        }

        $demoPassword = (string) env('CRIRMS_DEMO_PASSWORD', 'Crirms@Local2026!');

        $accounts = [
            ['username' => 'superadmin', 'name' => 'DEVEMMZ Super Administrator', 'email' => 'superadmin@devemmz.local', 'role' => 'Super Admin'],
            ['username' => 'sysadmin', 'name' => 'System Administrator', 'email' => 'sysadmin@diplahan.local', 'role' => 'Administrator'],
            ['username' => 'registrar', 'name' => 'Maria Elena Santos (MCR)', 'email' => 'registrar@diplahan.local', 'role' => 'Registrar'],
            ['username' => 'verifier', 'name' => 'Carlos Mendoza (Verifier)', 'email' => 'verifier@diplahan.local', 'role' => 'Verifier'],
            ['username' => 'encoder', 'name' => 'Ana Reyes (Encoder)', 'email' => 'encoder@diplahan.local', 'role' => 'Encoder'],
            ['username' => 'viewer', 'name' => 'LGU Records Viewer', 'email' => 'viewer@diplahan.local', 'role' => 'Viewer'],
        ];

        foreach ($accounts as $account) {
            $role = Role::query()->where('name', $account['role'])->first();

            User::query()->updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => Hash::make($demoPassword),
                    'role_id' => $role?->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
